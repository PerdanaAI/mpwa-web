import { dbQuery } from './index.js';
import { myCache } from '../lib/cache.js';

const NEGATIVE_TTL = 60;

const remember = async (key, loader, { negativeTtl = NEGATIVE_TTL, isEmpty = (value) => !value || value.length === 0 } = {}) => {
  if (myCache.has(key)) return myCache.get(key);
  const value = await loader();
  myCache.set(key, value, isEmpty(value) ? negativeTtl : undefined);
  return value;
};

const getDevice = (deviceBody) =>
  remember(`device:${deviceBody}`, async () => {
    const rows = await dbQuery('SELECT * FROM devices WHERE body = ? LIMIT 1', [String(deviceBody)]);
    return rows.length > 0 ? rows : null;
  });

const getUrlWebhook = async (deviceBody) => {
  const device = await getDevice(deviceBody);
  return device?.[0]?.webhook ?? null;
};

const findAutoreply = async (deviceBody, typeKeyword, keywords) => {
  const device = await getDevice(deviceBody);
  if (!device) return [];
  const clean = [...new Set(keywords.filter(Boolean))];
  if (clean.length === 0) return [];
  const conditions = clean.map(() => 'FIND_IN_SET(?, keyword) > 0').join(' OR ');
  return dbQuery(
    `SELECT * FROM autoreplies WHERE (${conditions}) AND type_keyword = ? AND device_id = ? AND status = 'Active' LIMIT 1`,
    [...clean, typeKeyword, device[0].id]
  );
};

const isExistsEqualCommand = (keyword, deviceBody) =>
  remember(`equal:${deviceBody}:${keyword}`, () => findAutoreply(deviceBody, 'Equal', [keyword]));

const isExistsContainCommand = (keyword, deviceBody) =>
  remember(`contain:${deviceBody}:${keyword}`, () => findAutoreply(deviceBody, 'Contain', String(keyword).split(/\s+/)));

const getDeviceOwner = async (deviceBody) => {
  const device = await getDevice(deviceBody);
  return device ? Number(device[0].user_id) : null;
};

const userOwnsDevice = async (userId, deviceBody) => {
  const rows = await dbQuery('SELECT id FROM devices WHERE body = ? AND user_id = ? LIMIT 1', [String(deviceBody), Number(userId)]);
  return rows.length > 0;
};

const listConnectedDevices = () => dbQuery("SELECT body FROM devices WHERE status = 'Connected'");

export {
  getDevice,
  getUrlWebhook,
  getDeviceOwner,
  userOwnsDevice,
  listConnectedDevices,
  isExistsEqualCommand,
  isExistsContainCommand,
};
