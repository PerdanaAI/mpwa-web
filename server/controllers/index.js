import QRCode from 'qrcode';
import * as wa from '../whatsapp.js';
import logger from '../lib/pino.js';

const log = logger.child({ module: 'controllers' });

const QR_WAIT_MS = 30_000;

const invalid = (res, message = 'Check your parameter') => res.send({ status: false, message });

const reply = (res, result) =>
  result ? res.send({ status: true, data: result }) : res.send({ status: false, message: 'Check your whatsapp connection' });

const text = (value) => (value === undefined || value === null ? '' : String(value));

const parseJson = (value, fallback = null) => {
  try {
    return typeof value === 'string' ? JSON.parse(value) : value ?? fallback;
  } catch {
    return fallback;
  }
};

const waitForPairing = (token) =>
  new Promise((resolve) => {
    const connection = wa.sock[token];
    if (!connection) return resolve({ status: 'processing', qrcode: null, message: 'Processing' });

    const finish = (payload) => {
      clearTimeout(timer);
      connection.ev.off('connection.update', onUpdate);
      resolve(payload);
    };

    const onUpdate = async (update) => {
      if (update.connection === 'open') return finish({ status: true, qrcode: null, message: 'Connected' });
      if (update.connection === 'close') return finish({ status: false, qrcode: null, message: 'Disconnected' });
      if (update.qr) {
        try {
          finish({ status: 'qrcode', qrcode: await QRCode.toDataURL(update.qr), message: 'Scan this QR code with your WhatsApp' });
        } catch (error) {
          log.warn({ message: error.message }, 'qr rendering failed');
        }
      }
    };

    const timer = setTimeout(() => finish({ status: false, qrcode: null, message: 'Timeout' }), QR_WAIT_MS);
    connection.ev.on('connection.update', onUpdate);
  });

const createInstance = async (req, res) => {
  const { token } = req.body;
  if (!wa.isValidToken(token)) return res.status(403).end('Token needed');
  try {
    const first = await wa.connectToWhatsApp(token);
    if (first?.status === true) return res.send({ status: true, qrcode: null, message: 'Connected' });
    if (first?.status === false) return res.send({ status: false, qrcode: null, message: first.message });
    if (first?.qrcode) {
      return res.send({ status: 'qrcode', qrcode: first.qrcode, message: 'Scan this QR code with your WhatsApp' });
    }
    return res.send(await waitForPairing(token));
  } catch (error) {
    log.warn({ token, message: error.message }, 'instance creation failed');
    return res.send({ status: false, message: 'Failed to create the connection' });
  }
};

const sendAvailable = async (req, res) => {
  const { body } = req.body;
  if (wa.isValidToken(body)) await wa.sendAvailable(body);
  return res.end();
};

const sendText = async (req, res) => {
  const { token, number, msgid, text: message } = req.body;
  if (!token || !number || !message) return invalid(res);
  return reply(res, await wa.sendText(token, number, msgid ?? '', message));
};

const sendTextChannel = async (req, res) => {
  const { token, number, text: message } = req.body;
  if (!token || !number || !message) return invalid(res);
  return reply(res, await wa.sendTextChannel(token, number, message));
};

const sendLocation = async (req, res) => {
  const { token, number, msgid, latitude, longitude } = req.body;
  if (!token || !number || !latitude || !longitude) return invalid(res);
  return reply(res, await wa.sendLocation(token, number, msgid, latitude, longitude));
};

const sendProduct = async (req, res) => {
  const { token, number, product_id, phone, product_title, company_name, description, price, old_price, currency, image, message, msgid } = req.body;
  if (!token || !number || !product_id || !phone) return invalid(res);
  return reply(
    res,
    await wa.sendProduct(token, number, {
      product_id,
      phone,
      title: product_title,
      company: company_name,
      description,
      price,
      old_price,
      currency,
      image,
      message,
      msgid: msgid ?? '',
    })
  );
};

const sendVcard = async (req, res) => {
  const { token, number, name, phone, msgid } = req.body;
  if (!token || !number || !name || !phone) return invalid(res);
  return reply(res, await wa.sendVcard(token, number, name, phone, msgid ?? ''));
};

const sendMedia = async (req, res) => {
  const { token, number, type, url, caption, ptt, msgid, viewonce, filename } = req.body;
  if (!token || !number || !type || !url) return invalid(res);
  return reply(
    res,
    await wa.sendMedia(token, number, type, url, caption ?? '', ptt, viewonce ?? false, filename, msgid ?? '')
  );
};

const sendSticker = async (req, res) => {
  const { token, number, url, msgid } = req.body;
  if (!token || !number || !url) return invalid(res);
  return reply(res, await wa.sendSticker(token, number, url, msgid ?? ''));
};

const sendButtonMessage = async (req, res) => {
  const { token, number, button, message, footer, image, msgid } = req.body;
  const buttons = parseJson(button);
  if (!token || !number || !message || !Array.isArray(buttons) || buttons.length === 0) return invalid(res);
  return reply(res, await wa.sendButtonMessage(token, number, buttons, message, footer, image || null, msgid ?? ''));
};

const sendListMessage = async (req, res) => {
  const { token, number, list, text: message, footer, title, buttonText, msgid, image } = req.body;
  const sections = parseJson(list);
  if (!token || !number || !message || !title || !buttonText || !Array.isArray(sections)) return invalid(res);
  return reply(
    res,
    await wa.sendListMessage(token, number, sections, message, footer ?? '', title, buttonText, msgid ?? '', image || null)
  );
};

const sendPoll = async (req, res) => {
  const { token, number, name, options, countable, msgid } = req.body;
  const values = parseJson(options);
  if (!token || !number || !name || !Array.isArray(values) || values.length < 2) return invalid(res);
  return reply(res, await wa.sendPollMessage(token, number, name, values, countable, msgid ?? ''));
};

const fetchGroups = async (req, res) => {
  const { token } = req.body;
  if (!token) return invalid(res);
  return reply(res, await wa.fetchGroups(token));
};

const fetchChannel = async (req, res) => {
  const { token, code } = req.body;
  if (!token || !code) return invalid(res);
  return reply(res, await wa.fetchChannel(token, text(code)));
};

const logoutDevice = async (req, res) => {
  const { token } = req.body;
  if (!token) return invalid(res);
  return res.send(await wa.deleteCredentials(token));
};

const checkNumber = async (req, res) => {
  const { token, number } = req.body;
  if (!token || !number) return invalid(res);
  return res.send({ status: true, active: await wa.isExist(token, number) });
};

const initialize = async (req, res) => {
  const { token } = req.body;
  if (!token) return invalid(res, 'Wrong Parameters');
  return res.send(await wa.initialize(token));
};

const deleteCredentials = logoutDevice;

export {
  createInstance,
  sendAvailable,
  sendText,
  sendTextChannel,
  sendLocation,
  sendVcard,
  sendMedia,
  sendSticker,
  sendButtonMessage,
  sendProduct,
  sendListMessage,
  sendPoll,
  fetchGroups,
  fetchChannel,
  logoutDevice,
  deleteCredentials,
  checkNumber,
  initialize,
};
