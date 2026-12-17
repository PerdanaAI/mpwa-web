import axios from 'axios';
import { assertUrl, guardedRequestOptions } from './netguard.js';
import logger from './pino.js';

const DROPPED_KEYS = /(sha(256|1|512)|md5|thumbnail|mediaKey)$/i;

const isNumericKeyObject = (value) => {
  if (!value || typeof value !== 'object' || Array.isArray(value)) return false;
  const keys = Object.keys(value);
  return keys.length >= 8 && keys.every((key) => /^\d+$/.test(key));
};

const sanitize = (input) => {
  if (input === null || typeof input !== 'object') return input;
  if (Array.isArray(input)) return input.map(sanitize).filter((value) => value !== undefined);
  const output = {};
  for (const [key, value] of Object.entries(input)) {
    if (key === 'messageContextInfo' || DROPPED_KEYS.test(key) || isNumericKeyObject(value)) continue;
    const cleaned = sanitize(value);
    if (cleaned !== undefined) output[key] = cleaned;
  }
  return output;
};

const sendWebhook = async ({ command, bufferImage, from, name, url, participant, webhookFull, data }) => {
  const payload = {
    message: command,
    bufferImage: bufferImage ?? null,
    from,
    name,
    participant,
  };

  if (webhookFull) {
    payload.data = sanitize(structuredClone(data || {}));
  }

  try {
    assertUrl(url, 'webhook');
    const response = await axios.post(url, payload, {
      ...guardedRequestOptions('webhook'),
      headers: { 'Content-Type': 'application/json; charset=utf-8' },
      timeout: 30000,
      maxBodyLength: Infinity,
      maxContentLength: 10 * 1024 * 1024,
    });
    return response.data !== undefined ? response.data : true;
  } catch (error) {
    logger.warn({ url, message: error.message }, 'webhook delivery failed');
    return false;
  }
};

export { sendWebhook };
