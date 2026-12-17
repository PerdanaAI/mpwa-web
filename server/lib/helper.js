import { downloadContentFromMessage, getInteractiveResponse, normalizeMessageContent } from 'baileys';

const MEDIA_LIMIT_BYTES = (Number.parseInt(process.env.NODE_WEBHOOK_MEDIA_MAX_MB, 10) || 25) * 1024 * 1024;

const MEDIA_TYPES = {
  imageMessage: 'image',
  videoMessage: 'video',
  audioMessage: 'audio',
  documentMessage: 'document',
  stickerMessage: 'sticker',
};

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function formatReceipt(phoneNumber) {
  const value = String(phoneNumber ?? '');
  if (value.endsWith('@g.us') || value.endsWith('@newsletter') || value.endsWith('@lid')) return value;
  if (value.endsWith('@s.whatsapp.net')) return value;
  let digits = value.replace(/\D/g, '');
  if (digits.startsWith('08')) digits = `62${digits.slice(1)}`;
  if (digits.startsWith('00')) digits = digits.slice(2);
  return `${digits}@s.whatsapp.net`;
}

async function asyncForEach(array, callback) {
  for (let index = 0; index < array.length; index++) {
    await callback(array[index], index, array);
  }
}

function removeForbiddenCharacters(inputString) {
  return String(inputString ?? '').replace(/[\x00-\x1F\x7F-\x9F'\\"]/g, '');
}

function extractText(content) {
  if (!content) return '';
  if (content.conversation) return content.conversation;
  if (content.extendedTextMessage?.text) return content.extendedTextMessage.text;
  if (content.imageMessage?.caption) return content.imageMessage.caption;
  if (content.videoMessage?.caption) return content.videoMessage.caption;
  if (content.documentMessage?.caption) return content.documentMessage.caption;
  return '';
}

function extractInteractiveText(message) {
  const reply = getInteractiveResponse(message);
  if (!reply) return '';
  if (reply.type === 'list') return reply.title || '';
  if (reply.type === 'native_flow') {
    const fromBody = String(reply.text || '').split('\n')[0];
    if (fromBody) return fromBody;
    return reply.params?.display_text || reply.params?.title || '';
  }
  return reply.text || '';
}

function locateMedia(content) {
  if (!content) return null;
  for (const [key, type] of Object.entries(MEDIA_TYPES)) {
    if (content[key]) return { type, payload: content[key] };
  }
  return null;
}

async function downloadMedia(media) {
  const declared = Number(media.payload.fileLength);
  if (Number.isFinite(declared) && declared > MEDIA_LIMIT_BYTES) return null;
  const chunks = [];
  let total = 0;
  const stream = await downloadContentFromMessage(media.payload, media.type);
  for await (const chunk of stream) {
    total += chunk.length;
    if (total > MEDIA_LIMIT_BYTES) return null;
    chunks.push(chunk);
  }
  return Buffer.concat(chunks).toString('base64');
}

function resolveSender(key) {
  const candidates = [key?.remoteJid, key?.remoteJidAlt];
  return candidates.find((jid) => typeof jid === 'string' && jid.endsWith('s.whatsapp.net')) || null;
}

async function parseIncomingMessage(incomingMessage, { withMedia = true } = {}) {
  const content = normalizeMessageContent(incomingMessage.message) || {};
  const interactiveText = extractInteractiveText(incomingMessage.message);
  const rawText = interactiveText || extractText(content);
  const command = removeForbiddenCharacters(String(rawText).toLowerCase());

  const media = locateMedia(content);
  let bufferImage = null;
  if (media && withMedia) {
    try {
      bufferImage = await downloadMedia(media);
    } catch {
      bufferImage = null;
    }
  }

  const sender = resolveSender(incomingMessage.key);

  return {
    command,
    bufferImage,
    type: media?.type ?? null,
    from: sender ? sender.split('@')[0].split(':')[0] : '',
    loadMedia: media ? () => downloadMedia(media).catch(() => null) : async () => null,
  };
}

async function getSavedPhoneNumber(token) {
  if (!token) throw new Error('Phone number not found.');
  await wait(2000);
  return token;
}

export { prepareMediaMessage, Button, Row, ListSection, Section, formatButtonMsg, formatListMsg } from './legacy.js';

export {
  wait,
  formatReceipt,
  asyncForEach,
  removeForbiddenCharacters,
  parseIncomingMessage,
  getSavedPhoneNumber,
  extractText,
};
