import fs from 'fs';
import path from 'path';
import NodeCache from 'node-cache';
import QRCode from 'qrcode';
import makeWASocket, {
  Browsers,
  DisconnectReason,
  fetchLatestWaWebVersion,
  isJidNewsletter,
  isJidStatusBroadcast,
  makeCacheableSignalKeyStore,
  useMultiFileAuthState,
} from 'baileys';
import { paths } from './config.js';
import { dbQuery, setStatus } from './database/index.js';
import { getDevice, getDeviceOwner } from './database/model.js';
import { callHook } from './pluginLoader.js';
import { IncomingMessage } from './controllers/incomingMessage.js';
import { formatReceipt, getSavedPhoneNumber, wait } from './lib/helper.js';
import { buildContent } from './lib/outgoing.js';
import { randomizeText } from './lib/template.js';
import baileysLogger from './lib/pino.js';

const logger = baileysLogger.child({ module: 'whatsapp' });
const socketLogger = baileysLogger.child({ module: 'baileys' });

const sock = {};
const qrcode = {};
const pairingCode = {};

const pendingConnections = new Map();
const reconnectTimers = new Map();
const reconnectAttempts = new Map();
const closingByRequest = new Set();

const msgRetryCounterCache = new NodeCache({ stdTTL: 3600, useClones: false });
const groupMetadataCache = new NodeCache({ stdTTL: 300, useClones: false });

const RECONNECT_DELAYS = [3000, 5000, 10000, 20000, 30000];
const VERSION_TTL_MS = 6 * 60 * 60 * 1000;
const DEFAULT_AVATAR = 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/1200px-WhatsApp.svg.png';

let io = null;
let cachedVersion = null;

const setSocketIO = (instance) => {
  io = instance;
};

const isValidToken = (token) => /^\d{5,20}$/.test(String(token ?? ''));

const credentialsPath = (token) => path.join(paths.credentials, String(token));

const hasCredentials = (token) => fs.existsSync(path.join(credentialsPath(token), 'creds.json'));

const roomOf = (token) => `device:${token}`;

const emitDevice = (token, event, payload) => {
  io?.to(roomOf(token)).emit(event, payload);
};

const getWaVersion = async () => {
  if (cachedVersion && Date.now() - cachedVersion.fetchedAt < VERSION_TTL_MS) return cachedVersion.version;
  try {
    const { version, error } = await fetchLatestWaWebVersion();
    if (!error && Array.isArray(version)) {
      cachedVersion = { version, fetchedAt: Date.now() };
      return version;
    }
  } catch (error) {
    logger.warn({ message: error.message }, 'could not fetch the latest WhatsApp Web version');
  }
  return cachedVersion?.version;
};

const isLive = (connection) => Boolean(connection?.user && connection?.ws?.isOpen);

const clearReconnect = (token) => {
  clearTimeout(reconnectTimers.get(token));
  reconnectTimers.delete(token);
};

const teardown = (connection) => {
  if (!connection) return;
  try {
    connection.ev.removeAllListeners();
  } catch {}
  try {
    Promise.resolve(connection.end(undefined)).catch(() => {});
  } catch {}
};

const removeCredentials = (token) => {
  fs.rmSync(credentialsPath(token), { recursive: true, force: true });
};

const getPpUrl = async (token, jid) => {
  try {
    return (await sock[token].profilePictureUrl(jid, 'image')) || DEFAULT_AVATAR;
  } catch {
    return DEFAULT_AVATAR;
  }
};

const scheduleReconnect = (token, delay) => {
  clearReconnect(token);
  const attempt = reconnectAttempts.get(token) ?? 0;
  const wanted = delay ?? RECONNECT_DELAYS[Math.min(attempt, RECONNECT_DELAYS.length - 1)];
  reconnectAttempts.set(token, attempt + 1);
  reconnectTimers.set(
    token,
    setTimeout(() => {
      reconnectTimers.delete(token);
      connectToWhatsApp(token).catch((error) => logger.warn({ token, message: error.message }, 'reconnect failed'));
    }, wanted)
  );
};

const handleLoggedOut = async (token) => {
  clearReconnect(token);
  reconnectAttempts.delete(token);
  teardown(sock[token]);
  delete sock[token];
  delete qrcode[token];
  delete pairingCode[token];
  removeCredentials(token);
  await setStatus(token, 'Disconnect');
  emitDevice(token, 'message', { token, message: 'Connection closed. You are logged out.' });
};

const handleConnectionClose = async (token, lastDisconnect) => {
  if (closingByRequest.has(token)) return;
  const code = lastDisconnect?.error?.output?.statusCode;
  if (code === DisconnectReason.loggedOut) return handleLoggedOut(token);
  if (code === DisconnectReason.restartRequired) return scheduleReconnect(token, 500);
  return scheduleReconnect(token);
};

const handleConnectionOpen = async (token, connection) => {
  clearReconnect(token);
  reconnectAttempts.delete(token);
  delete qrcode[token];
  delete pairingCode[token];
  await setStatus(token, 'Connected');
  const jid = `${connection.user.id.split(':')[0]}@s.whatsapp.net`;
  emitDevice(token, 'connection-open', { token, user: connection.user, ppUrl: await getPpUrl(token, jid) });
};

const bindCallHandlers = (token, connection) => {
  connection.ws.on('CB:call', async (call) => {
    try {
      const device = (await getDevice(token))?.[0];
      const text = device?.reject_message;
      const offer = call.content?.[0];
      if (text && offer?.tag === 'offer') {
        await connection.sendMessage(offer.attrs['call-creator'], { text });
      }
    } catch (error) {
      logger.warn({ token, message: error.message }, 'call notice failed');
    }
  });

  connection.ev.on('call', async (calls) => {
    try {
      const device = (await getDevice(token))?.[0];
      if (!device || (device.reject_call !== 1 && device.webhook_reject_call !== 1)) return;
      for (const call of calls) {
        if (call.status === 'offer') await connection.rejectCall(call.id, call.from);
      }
    } catch (error) {
      logger.warn({ token, message: error.message }, 'call rejection failed');
    }
  });
};

const bindRateLimitWatcher = (token, connection) => {
  connection.ws.on('CB:iq', (frame) => {
    if (frame?.attrs?.type !== 'error' || !Array.isArray(frame.content)) return;
    const errorNode = frame.content.find((node) => node.tag === 'error');
    if (errorNode?.attrs?.code === '429') {
      emitDevice(token, 'rate-limit', {
        token,
        message: 'You have made too many requests. Please wait a while before trying again.',
      });
    }
  });
};

const bindGroupCache = (connection) => {
  const refresh = async (id) => {
    try {
      groupMetadataCache.set(id, await connection.groupMetadata(id));
    } catch {
      groupMetadataCache.del(id);
    }
  };
  connection.ev.on('groups.update', (updates) => updates.forEach((update) => update.id && refresh(update.id)));
  connection.ev.on('group-participants.update', (event) => event.id && refresh(event.id));
};

const phoneJidFor = async (connection, lid) => {
  try {
    const pn = await connection.signalRepository?.lidMapping?.getPNForLID(lid);
    return pn ? (pn.includes('@') ? pn : `${pn}@s.whatsapp.net`) : null;
  } catch {
    return null;
  }
};

const stripDevice = (jid) => (typeof jid === 'string' ? jid.replace(/:\d+@/, '@') : jid);

const resolveLidAddresses = async (connection, upsert) => {
  for (const message of upsert?.messages ?? []) {
    const key = message?.key;
    if (!key) continue;
    key.remoteJid = stripDevice(key.remoteJid);
    key.remoteJidAlt = stripDevice(key.remoteJidAlt);
    key.participant = stripDevice(key.participant);
    key.participantAlt = stripDevice(key.participantAlt);
    if (key.remoteJid?.endsWith('@lid') && !key.remoteJidAlt) key.remoteJidAlt = (await phoneJidFor(connection, key.remoteJid)) ?? undefined;
    if (key.participant?.endsWith('@lid') && !key.participantAlt) key.participantAlt = (await phoneJidFor(connection, key.participant)) ?? undefined;
    key.remoteJidAlt = stripDevice(key.remoteJidAlt);
    key.participantAlt = stripDevice(key.participantAlt);
  }
};

const bindMessages = (token, connection) => {
  connection.ev.on('messages.upsert', async (upsert) => {
    await resolveLidAddresses(connection, upsert);
    const ownerId = await getDeviceOwner(token).catch(() => null);
    IncomingMessage(upsert, connection, ownerId, token, io).catch((error) =>
      logger.error({ token, message: error.message }, 'incoming message failed')
    );
    await callHook('messageProcessor', 'handleUpsert', upsert, token, ownerId, io);
    await callHook('whatsapp', 'onMessagesUpsert', upsert, connection, ownerId, token, io);
  });
};

const createConnection = async (token, { usePairingCode }) => {
  const { state, saveCreds } = await useMultiFileAuthState(credentialsPath(token));
  const device = (await dbQuery('SELECT set_available FROM devices WHERE body = ? LIMIT 1', [token]))[0];
  const version = await getWaVersion();

  const connection = makeWASocket({
    ...(version ? { version } : {}),
    logger: socketLogger,
    auth: { creds: state.creds, keys: makeCacheableSignalKeyStore(state.keys, socketLogger) },
    browser: Browsers.macOS('Safari'),
    printQRInTerminal: false,
    fireInitQueries: false,
    markOnlineOnConnect: device ? device.set_available !== 0 : true,
    generateHighQualityLinkPreview: true,
    connectTimeoutMs: 30_000,
    defaultQueryTimeoutMs: undefined,
    keepAliveIntervalMs: 20_000,
    retryRequestDelayMs: 2000,
    qrTimeout: 60_000,
    emitOwnEvents: false,
    msgRetryCounterCache,
    cachedGroupMetadata: async (jid) => groupMetadataCache.get(jid),
    shouldIgnoreJid: (jid) => isJidNewsletter(jid) || isJidStatusBroadcast(jid),
  });

  adaptLegacyRelay(connection);

  sock[token] = connection;

  connection.ev.on('creds.update', saveCreds);

  connection.ev.on('connection.update', async (update) => {
    if (sock[token] !== connection) return;
    const { connection: status, lastDisconnect, qr } = update;

    if (qr) {
      try {
        qrcode[token] = await QRCode.toDataURL(qr);
        emitDevice(token, 'qrcode', { token, data: qrcode[token], message: 'Scan this QR code with your WhatsApp' });
      } catch (error) {
        logger.warn({ token, message: error.message }, 'qr rendering failed');
      }
    }

    if (status === 'open') await handleConnectionOpen(token, connection);
    if (status === 'close') await handleConnectionClose(token, lastDisconnect);
  });

  bindCallHandlers(token, connection);
  bindRateLimitWatcher(token, connection);
  bindGroupCache(connection);
  bindMessages(token, connection);

  if (usePairingCode && !state.creds.registered) {
    getSavedPhoneNumber(token)
      .then((phone) => connection.requestPairingCode(phone))
      .then((code) => {
        pairingCode[token] = code;
        emitDevice(token, 'code', { token, data: code, message: 'Use this code to pair your device' });
      })
      .catch((error) => {
        logger.warn({ token, message: error.message }, 'pairing code request failed');
        emitDevice(token, 'message', { token, message: 'Failed to generate pairing code. Please try again.' });
      });
  }

  return connection;
};

const adaptLegacyRelay = (connection) => {
  const relay = connection.relayMessage.bind(connection);
  connection.relayMessage = async (jid, message, options = {}) => {
    if (message?.interactive && !message.interactiveMessage) {
      const sent = await connection.sendMessage(jid, message, options.messageId ? { messageId: options.messageId } : {});
      return sent?.key?.id;
    }
    return relay(jid, message, options);
  };
};

const connectToWhatsApp = async (token, socket = null, usePairingCode = false) => {
  token = String(token ?? '');
  if (!isValidToken(token)) return { status: false, message: 'Invalid device' };

  const [device] = await dbQuery('SELECT id FROM devices WHERE body = ? LIMIT 1', [token]);
  if (!device) return { status: false, message: 'Device not found' };

  if (typeof socket?.join === 'function') socket.join(roomOf(token));

  if (isLive(sock[token])) {
    const jid = `${sock[token].user.id.split(':')[0]}@s.whatsapp.net`;
    emitDevice(token, 'connection-open', { token, user: sock[token].user, ppUrl: await getPpUrl(token, jid) });
    return { status: true, message: 'Already connected', sock: sock[token] };
  }

  if (pendingConnections.has(token)) {
    await pendingConnections.get(token).catch(() => {});
    return { sock: sock[token], qrcode: qrcode[token] };
  }

  const task = (async () => {
    clearReconnect(token);
    if (sock[token]) {
      teardown(sock[token]);
      delete sock[token];
    }
    closingByRequest.delete(token);
    await createConnection(token, { usePairingCode });
  })();

  pendingConnections.set(token, task);
  try {
    await task;
  } finally {
    pendingConnections.delete(token);
  }

  return { sock: sock[token], qrcode: qrcode[token] };
};

const waitForOpen = (token, timeoutMs) =>
  new Promise((resolve) => {
    const connection = sock[token];
    if (!connection) return resolve(false);
    if (isLive(connection)) return resolve(true);
    const timer = setTimeout(() => {
      connection.ev.off('connection.update', onUpdate);
      resolve(false);
    }, timeoutMs);
    function onUpdate(update) {
      if (update.connection === 'open' || update.connection === 'close' || update.qr) {
        clearTimeout(timer);
        connection.ev.off('connection.update', onUpdate);
        resolve(update.connection === 'open');
      }
    }
    connection.ev.on('connection.update', onUpdate);
  });

const connectWaBeforeSend = async (token) => {
  if (!isValidToken(token)) return false;
  if (isLive(sock[token])) return true;
  if (!hasCredentials(token)) return false;
  await connectToWhatsApp(token);
  return waitForOpen(token, 8000);
};

const ensureConnection = async (token) => {
  if (!(await connectWaBeforeSend(token))) throw new Error('Device is not connected');
  return sock[token];
};

const stubQuote = (jid, msgid) => ({ key: { remoteJid: jid, id: msgid, fromMe: false }, message: { conversation: '' } });

const recordOutgoing = async (token, sent, summary, kind = 'text', source = 'api', interactive = null) => {
  if (!sent?.key) return;
  try {
    const ownerId = await getDeviceOwner(token);
    const upsert = {
      messages: [
        {
          key: sent.key,
          messageTimestamp: Math.floor(Date.now() / 1000),
          message: { conversation: String(summary || 'Message') },
          x_kind: kind,
          x_source: source,
          x_interactive: interactive,
        },
      ],
    };
    await callHook('messageProcessor', 'handleUpsert', upsert, token, ownerId, io);
  } catch (error) {
    logger.warn({ token, message: error.message }, 'outgoing message could not be recorded');
  }
};

const deliver = async (token, recipient, content, { msgid, quoted, summary, kind, interactive, cleanup, record = true } = {}) => {
  try {
    const connection = await ensureConnection(token);
    const jid = formatReceipt(recipient);
    const options = quoted ? { quoted } : msgid ? { quoted: stubQuote(jid, msgid) } : undefined;
    const result = await connection.sendMessage(jid, content, options);
    if (record) recordOutgoing(token, result, summary ?? content.text ?? content.caption, kind, 'api', interactive);
    return result;
  } catch (error) {
    logger.warn({ token, message: error.message }, 'message delivery failed');
    return false;
  } finally {
    if (cleanup) await cleanup();
  }
};

const sendSpec = async (token, recipient, spec, options = {}) => {
  try {
    const { content, cleanup, summary, kind, interactive } = await buildContent(spec);
    return await deliver(token, recipient, content, { ...options, cleanup, summary, kind, interactive });
  } catch (error) {
    logger.warn({ token, message: error.message }, 'message could not be prepared');
    return false;
  }
};

const sendAvailable = async (token) => {
  try {
    const device = (await getDevice(token))?.[0];
    await sock[token].sendPresenceUpdate(device?.set_available !== 1 ? 'available' : 'unavailable');
    return true;
  } catch {
    return false;
  }
};

const sendText = (token, recipient, msgid, message) =>
  deliver(token, recipient, { text: randomizeText(message) }, { msgid });

const sendMessage = (token, recipient, message) =>
  deliver(token, recipient, { text: randomizeText(message?.text) });

const sendTextChannel = (token, recipient, message) => {
  const jid = String(recipient).endsWith('@newsletter') ? recipient : `${recipient}@newsletter`;
  return deliver(token, jid, { text: randomizeText(message) }, { record: false });
};

const sendLocation = (token, recipient, msgid, latitude, longitude) =>
  sendSpec(token, recipient, { location: { degreesLatitude: latitude, degreesLongitude: longitude } }, { msgid });

const sendVcard = (token, recipient, name, phone, msgid) => {
  const displayName = String(name ?? '').replace(/[\r\n]+/g, ' ').trim();
  const digits = String(phone ?? '').replace(/\D/g, '');
  const vcard = `BEGIN:VCARD\nVERSION:3.0\nFN:${displayName}\nTEL;type=CELL;type=VOICE;waid=${digits}:+${digits}\nEND:VCARD`;
  return sendSpec(token, recipient, { contacts: { displayName, contacts: [{ vcard }] } }, { msgid });
};

const sendSticker = (token, recipient, url, msgid) => sendSpec(token, recipient, { type: 'sticker', url }, { msgid });

const sendMedia = (token, recipient, mediaType, url, caption, ptt, viewonce, fileName, msgid) =>
  sendSpec(token, recipient, { type: mediaType, url, caption, viewonce, ptt, filename: fileName }, { msgid });

const sendButtonMessage = (token, recipient, buttons, message, footer, image, msgid) =>
  sendSpec(
    token,
    recipient,
    { buttons, text: message, footer, ...(image ? { image: { url: image } } : {}) },
    { msgid }
  );

const sendListMessage = (token, recipient, sections, message, footer, title, buttonText, msgid, image) =>
  sendSpec(
    token,
    recipient,
    { sections, text: message, footer, title, buttonText, ...(image ? { image: { url: image } } : {}) },
    { msgid }
  );

const toAmount = (value) => (Number.parseInt(value, 10) || 0) * 1000;

const sendProduct = (token, recipient, data) => {
  const { product_id, phone, title, company, description, price, old_price, currency, image, message, msgid } = data;
  const product = {
    productImage: { url: image || 'https://placehold.co/600x400?text=No+Image' },
    productId: product_id ?? '',
    productImageCount: 1,
    title: title ?? '',
    description: description ?? '',
    currencyCode: currency || 'IDR',
    retailerId: company ?? '',
    url: '',
    signedUrl: '',
  };

  if (price && old_price) {
    product.priceAmount1000 = toAmount(old_price);
    product.salePriceAmount1000 = toAmount(price);
  } else {
    product.priceAmount1000 = toAmount(price);
  }

  return sendSpec(
    token,
    recipient,
    {
      product,
      businessOwnerJid: `${String(phone ?? '').replace(/\D/g, '')}@s.whatsapp.net`,
      caption: description ?? '',
      title: title ?? '',
      footer: message ?? '',
    },
    { msgid }
  );
};

const sendPollMessage = (token, recipient, name, values, selectableCount, msgid) =>
  sendSpec(
    token,
    recipient,
    { poll: { name, values, selectableCount: selectableCount === true || selectableCount === '1' || selectableCount === 'true' ? 1 : Number(selectableCount) || 0 } },
    { msgid, record: false }
  );

const fetchGroups = async (token) => {
  try {
    const connection = await ensureConnection(token);
    const groups = await connection.groupFetchAllParticipating();
    for (const [id, metadata] of Object.entries(groups)) groupMetadataCache.set(id, metadata);
    const list = Object.values(groups);
    for (const group of list) {
      for (const participant of group.participants ?? []) {
        if (participant.phoneNumber) continue;
        const jid = participant.id?.endsWith('@lid') ? await phoneJidFor(connection, participant.id) : participant.id;
        if (jid) participant.phoneNumber = jid;
      }
    }
    return list;
  } catch (error) {
    logger.warn({ token, message: error.message }, 'group fetch failed');
    return false;
  }
};

const fetchChannel = async (token, code) => {
  try {
    const connection = await ensureConnection(token);
    const result = await connection.query({
      tag: 'iq',
      attrs: { id: connection.generateMessageTag(), type: 'get', xmlns: 'w:mex', to: 's.whatsapp.net' },
      content: [
        {
          tag: 'query',
          attrs: { query_id: '6620195908089573' },
          content: Buffer.from(
            JSON.stringify({
              variables: {
                newsletter_id: code,
                input: { key: code, type: 'INVITE', view_role: 'GUEST' },
                fetch_viewer_metadata: true,
                fetch_full_image: true,
                fetch_creation_time: true,
              },
            })
          ),
        },
      ],
    });
    const node = result.content.find((item) => item.tag === 'result');
    return JSON.parse(node.content.toString()).data.xwa2_newsletter;
  } catch (error) {
    logger.warn({ token, message: error.message }, 'channel lookup failed');
    return false;
  }
};

const isExist = async (token, phoneNumber) => {
  try {
    const value = String(phoneNumber ?? '');
    if (!(await connectWaBeforeSend(token))) return false;
    if (value.includes('@g.us') || value.includes('@newsletter')) return true;
    const [result] = (await sock[token].onWhatsApp(`+${value}`)) ?? [];
    return value.length > 11 ? result?.exists ? result : false : true;
  } catch {
    return false;
  }
};

const deleteCredentials = async (token, socket = null) => {
  token = String(token ?? '');
  if (!isValidToken(token)) return { status: false, message: 'Invalid device' };

  emitDevice(token, 'message', { token, message: 'Logout Progres..' });
  closingByRequest.add(token);
  clearReconnect(token);

  try {
    const connection = sock[token];
    if (connection) {
      try {
        await connection.logout();
      } catch {}
      teardown(connection);
    }
    delete sock[token];
    delete qrcode[token];
    delete pairingCode[token];
    reconnectAttempts.delete(token);
    removeCredentials(token);
    await setStatus(token, 'Disconnect');

    emitDevice(token, 'Unauthorized', token);
    emitDevice(token, 'message', { token, message: 'Connection closed. You are logged out.' });
    socket?.leave?.(roomOf(token));

    return { status: true, message: 'Deleting session and credential' };
  } catch (error) {
    logger.warn({ token, message: error.message }, 'logout failed');
    return { status: true, message: 'Nothing deleted' };
  } finally {
    closingByRequest.delete(token);
  }
};

const initialize = async (token) => {
  if (!isValidToken(token)) return { status: false, message: 'Wrong Parameters' };
  if (!hasCredentials(token)) return { status: false, message: `${token} Connection failed,please scan first` };
  if (sock[token] && !isLive(sock[token])) {
    teardown(sock[token]);
    delete sock[token];
  }
  const connected = await connectWaBeforeSend(token);
  return {
    status: connected,
    message: connected ? `${token} connection restored` : `${token} connection failed`,
  };
};

const restoreConnectedDevices = async (rows) => {
  for (const { body } of rows) {
    if (isValidToken(body) && hasCredentials(body)) {
      connectToWhatsApp(body).catch((error) => logger.warn({ token: body, message: error.message }, 'restore failed'));
      await wait(250);
    }
  }
};

export {
  connectToWhatsApp,
  connectWaBeforeSend,
  restoreConnectedDevices,
  sendAvailable,
  sendText,
  sendMessage,
  sendTextChannel,
  sendLocation,
  sendProduct,
  sendVcard,
  sendSticker,
  sendMedia,
  sendButtonMessage,
  sendListMessage,
  sendPollMessage,
  sendSpec,
  randomizeText,
  isExist,
  isValidToken,
  getPpUrl,
  fetchGroups,
  fetchChannel,
  deleteCredentials,
  initialize,
  roomOf,
  sock,
  qrcode,
  setSocketIO,
};
