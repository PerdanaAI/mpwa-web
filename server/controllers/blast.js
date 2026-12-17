import { dbQuery } from '../database/index.js';
import * as wa from '../whatsapp.js';
import logger from '../lib/pino.js';
import { wait } from '../lib/helper.js';

const log = logger.child({ module: 'blast' });

const campaignQueues = new Map();

const enqueue = (campaignId, task) => {
  const running = campaignQueues.has(campaignId);
  const previous = campaignQueues.get(campaignId) ?? Promise.resolve();
  const next = previous
    .catch(() => {})
    .then(task)
    .catch((error) => log.error({ campaignId, message: error.message }, 'campaign failed'))
    .finally(() => {
      if (campaignQueues.get(campaignId) === next) campaignQueues.delete(campaignId);
    });
  campaignQueues.set(campaignId, next);
  return !running;
};

const updateStatus = (campaignId, receiver, status) =>
  dbQuery('UPDATE blasts SET status = ? WHERE receiver = ? AND campaign_id = ?', [status, String(receiver), campaignId]);

const isPending = async (campaignId, receiver) => {
  const rows = await dbQuery('SELECT status FROM blasts WHERE receiver = ? AND campaign_id = ? LIMIT 1', [String(receiver), campaignId]);
  return rows.length > 0 && rows[0].status === 'pending';
};

const nonNegative = (value) => {
  const parsed = Number(value);
  return Number.isFinite(parsed) ? Math.max(0, parsed) : 0;
};

const randomDelaySeconds = (min, max) => (max > min ? min + Math.floor(Math.random() * (max - min + 1)) : min);

const parseMessage = (raw) => {
  const value = typeof raw === 'string' ? JSON.parse(raw) : raw;
  return value && typeof value === 'object' ? value : { text: String(value ?? '') };
};

const processCampaign = async (campaignId, payload) => {
  const minDelay = nonNegative(payload.delay);
  const maxDelay = Math.max(minDelay, nonNegative(payload.delay_max));

  for (const item of payload.data) {
    if (!item?.receiver || !item.message || !payload.sender) continue;

    const seconds = randomDelaySeconds(minDelay, maxDelay);
    if (seconds > 0) await wait(seconds * 1000);

    if (!(await isPending(campaignId, item.receiver))) continue;

    try {
      const exists = await wa.isExist(payload.sender, `${String(item.receiver).replace(/\D/g, '')}@s.whatsapp.net`);
      if (!exists) {
        await updateStatus(campaignId, item.receiver, 'failed');
        continue;
      }

      const result = await wa.sendSpec(payload.sender, item.receiver, parseMessage(item.message));
      await updateStatus(campaignId, item.receiver, result ? 'success' : 'failed');
    } catch (error) {
      log.warn({ campaignId, receiver: item.receiver, message: error.message }, 'blast item failed');
      await updateStatus(campaignId, item.receiver, 'failed');
    }
  }
};

const sendBlastMessage = async (req, res) => {
  let payload;
  try {
    payload = JSON.parse(req.body.data);
  } catch {
    return res.status(400).send({ status: false, message: 'Invalid payload' });
  }

  const campaignId = payload?.campaign_id;
  if (!campaignId) return res.status(400).send({ status: false, message: 'Missing campaign identifier' });
  if (!Array.isArray(payload.data) || payload.data.length === 0) {
    return res.send({ status: 'in_progress', queued: false, processed: 0 });
  }

  const startedNow = enqueue(campaignId, () => processCampaign(campaignId, payload));
  return res.send({ status: 'in_progress', queued: !startedNow });
};

export { sendBlastMessage };
