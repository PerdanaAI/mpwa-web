import { isExistsContainCommand, isExistsEqualCommand, getDevice, getUrlWebhook } from '../database/model.js';
import { callHook, callHookUntilHandled, getPluginModules } from '../pluginLoader.js';
import { canHandle, clearChatSession, generateReply, hasAnyProvider } from '../lib/ai.js';
import { buildContent } from '../lib/outgoing.js';
import { extractText, formatReceipt, parseIncomingMessage, wait } from '../lib/helper.js';
import { replaceName } from '../lib/template.js';
import { sendWebhook } from '../lib/webhook.js';
import logger from '../lib/pino.js';

const log = logger.child({ module: 'incoming' });

const IGNORED_JID_PREFIXES = ['155178684'];

const isChatJid = (jid) => typeof jid === 'string' && (jid.endsWith('s.whatsapp.net') || jid.endsWith('g.us'));

const resolveChatJid = (key) => [key?.remoteJid, key?.remoteJidAlt].find(isChatJid) ?? null;

const resolveParticipant = (key, remoteJid) => {
  if (remoteJid.endsWith('g.us')) {
    const jid = [key.participant, key.participantAlt].find((value) => typeof value === 'string' && value.endsWith('s.whatsapp.net'));
    return jid ? formatReceipt(jid) : key.participant ?? '';
  }
  return formatReceipt(remoteJid);
};

const allowedFor = (replyWhen, remoteJid) => {
  const isGroup = remoteJid.endsWith('@g.us');
  return replyWhen === 'All' || (replyWhen === 'Group' && isGroup) || (replyWhen === 'Personal' && !isGroup);
};

const markRead = (socket, key) => socket.readMessages([key]).catch(() => {});

const pause = (seconds) => {
  const value = Number(seconds);
  return Number.isFinite(value) && value > 0 ? wait(value * 1000) : Promise.resolve();
};

const showTyping = async (socket, remoteJid) => {
  await socket.presenceSubscribe(remoteJid);
  await socket.sendPresenceUpdate('composing', remoteJid);
};

const deepReplaceName = (value, name) => {
  if (typeof value === 'string') return replaceName(value, name);
  if (Array.isArray(value)) return value.map((item) => deepReplaceName(item, name));
  if (value && typeof value === 'object') {
    return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, deepReplaceName(item, name)]));
  }
  return value;
};

const normalizeReply = (raw, pushName) => {
  let reply = raw;
  if (typeof reply === 'string') {
    try {
      reply = JSON.parse(reply);
    } catch {
      reply = { text: reply };
    }
  }
  if (typeof reply === 'string') reply = { text: reply };
  if (!reply || typeof reply !== 'object' || Array.isArray(reply)) return null;
  return deepReplaceName(reply, pushName);
};

const dispatchReply = async ({ socket, remoteJid, reply, quoted, token, io, ownerId }) => {
  const { content, cleanup, summary, kind, interactive } = await buildContent(reply);
  try {
    const sent = await socket.sendMessage(remoteJid, content, quoted ? { quoted } : undefined);
    if (sent?.key) {
      await callHook(
        'messageProcessor',
        'handleUpsert',
        {
          messages: [
            {
              key: sent.key,
              messageTimestamp: Math.floor(Date.now() / 1000),
              message: { conversation: String(summary || 'Message') },
              x_kind: kind || 'text',
              x_source: 'bot',
              x_interactive: interactive ?? null,
            },
          ],
        },
        token,
        ownerId,
        io
      );
    }
    return sent;
  } finally {
    if (cleanup) await cleanup();
  }
};

const resolveAutoreply = async (command, token) => {
  const exact = await isExistsEqualCommand(command, token);
  if (exact.length > 0) return exact[0];
  const partial = await isExistsContainCommand(command, token);
  return partial.length > 0 ? partial[0] : null;
};

const prepareAutoreply = async ({ rule, socket, remoteJid, incoming }) => {
  if (!allowedFor(rule.reply_when, remoteJid)) return null;
  if (rule.is_read != 0) markRead(socket, incoming.key);
  if (rule.is_typing != 0) await showTyping(socket, remoteJid);
  await pause(rule.delay);
  return { raw: rule.reply, quoted: Boolean(rule.is_quoted) };
};

const prepareFallback = async ({ socket, device, remoteJid, incoming, parsed, rawText, participant, token, url }) => {
  const webhookResult = url
    ? await sendWebhook({
        command: parsed.command,
        bufferImage: parsed.bufferImage,
        from: parsed.from,
        name: incoming.pushName || '',
        url,
        participant,
        webhookFull: Number(device.webhook_full) === 1,
        data: incoming,
      })
    : false;

  if (webhookResult && typeof webhookResult === 'object') {
    if (device.webhook_read != 0) markRead(socket, incoming.key);
    if (device.webhook_typing != 0) await showTyping(socket, remoteJid);
    await pause(device.delay);
    return { raw: webhookResult, quoted: Boolean(webhookResult.quoted) };
  }

  if (!allowedFor(device.reply_when, remoteJid)) return null;
  if (!canHandle(device, rawText)) return null;

  if (Number(device.typebot) !== 3 && device.can_read_message != 0) markRead(socket, incoming.key);
  if (device.bot_typing != 0) await showTyping(socket, remoteJid);
  await pause(device.delay);

  const image = parsed.bufferImage ?? (parsed.type === 'image' ? await parsed.loadMedia() : null);
  const answer = await generateReply({
    device,
    rawText,
    command: parsed.command,
    image,
    from: parsed.from,
    deviceToken: token,
  });

  return answer ? { raw: answer, quoted: Boolean(answer.quoted) } : null;
};

const processMessage = async (incoming, socket, ownerId, token, io) => {
  if (incoming.key.fromMe === true) return;

  const remoteJid = resolveChatJid(incoming.key);
  if (!remoteJid || remoteJid === 'status@broadcast') return;
  if (IGNORED_JID_PREFIXES.some((prefix) => remoteJid.startsWith(prefix))) return;

  const device = (await getDevice(token))?.[0];
  if (!device) return;

  const url = await getUrlWebhook(token);
  const pluginsListening = (await getPluginModules('incomingMessage')).length > 0;
  const needsMedia = pluginsListening || Boolean(url) || hasAnyProvider(device) || Boolean(device.bexa_api_key);
  const parsed = await parseIncomingMessage(incoming, { withMedia: needsMedia });
  const rawText = extractText(incoming.message);
  const participant = resolveParticipant(incoming.key, remoteJid);

  const handled = await callHookUntilHandled('incomingMessage', 'onIncomingMessage', {
    incomingData: incoming,
    socket,
    userIdDB: ownerId,
    waToken: token,
    io,
    command: parsed.command,
    bufferImage: parsed.bufferImage,
    loadMedia: parsed.loadMedia,
    from: parsed.from,
    remoteJid,
    pushName: incoming.pushName || '',
  });
  if (handled) return;

  const rule = await resolveAutoreply(parsed.command, token);

  const plan = rule
    ? await prepareAutoreply({ rule, socket, remoteJid, incoming })
    : await prepareFallback({ socket, device, remoteJid, incoming, parsed, rawText, participant, token, url });

  if (!plan) return;

  const reply = normalizeReply(plan.raw, incoming.pushName || '');
  if (!reply) return;

  try {
    await dispatchReply({
      socket,
      remoteJid,
      reply,
      quoted: plan.quoted ? incoming : null,
      token,
      io,
      ownerId,
    });
  } finally {
    socket.sendPresenceUpdate('paused', remoteJid).catch(() => {});
  }
};

const IncomingMessage = async (upsert, socket, ownerId, token, io) => {
  if (!Array.isArray(upsert?.messages) || (upsert.type && upsert.type !== 'notify')) return;
  for (const incoming of upsert.messages) {
    try {
      await processMessage(incoming, socket, ownerId, token, io);
    } catch (error) {
      log.warn({ token, message: error.message }, 'message processing failed');
    }
  }
};

export { IncomingMessage, clearChatSession };
