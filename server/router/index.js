import express from 'express';
import * as controllers from '../controllers/index.js';
import { sendBlastMessage } from '../controllers/blast.js';
import { clearChatSession } from '../controllers/incomingMessage.js';
import { checkConnectionBeforeBlast, checkDestination } from '../lib/middleware.js';
import { requireInternalKey } from '../lib/auth.js';
import { myCache } from '../lib/cache.js';

const router = express.Router();

router.use((req, res, next) => (req.path.startsWith('/backend-') ? requireInternalKey(req, res, next) : next()));

const guarded = (handler) => (req, res, next) => Promise.resolve(handler(req, res, next)).catch(next);

router.post('/backend-logout', guarded(controllers.logoutDevice));
router.post('/backend-logout-device', guarded(controllers.logoutDevice));
router.post('/backend-generate-qr', guarded(controllers.createInstance));
router.post('/backend-initialize', guarded(controllers.initialize));

router.post('/backend-send-list', guarded(checkDestination), guarded(controllers.sendListMessage));
router.post('/backend-send-button', guarded(checkDestination), guarded(controllers.sendButtonMessage));
router.post('/backend-send-media', guarded(checkDestination), guarded(controllers.sendMedia));
router.post('/backend-send-sticker', guarded(checkDestination), guarded(controllers.sendSticker));
router.post('/backend-send-text', guarded(checkDestination), guarded(controllers.sendText));
router.post('/backend-send-text-channel', guarded(controllers.sendTextChannel));
router.post('/backend-send-location', guarded(checkDestination), guarded(controllers.sendLocation));
router.post('/backend-send-product', guarded(checkDestination), guarded(controllers.sendProduct));
router.post('/backend-send-vcard', guarded(checkDestination), guarded(controllers.sendVcard));
router.post('/backend-send-poll', guarded(checkDestination), guarded(controllers.sendPoll));

router.post('/backend-getgroups', guarded(controllers.fetchGroups));
router.post('/backend-getchannel', guarded(controllers.fetchChannel));
router.post('/backend-check-number', guarded(controllers.checkNumber));
router.post('/backend-blast', checkConnectionBeforeBlast, guarded(sendBlastMessage));

router.post('/backend-clearCache', guarded(async (req, res) => {
  clearChatSession();
  await controllers.sendAvailable(req, { end: () => {} });
  myCache.flushAll();
  res.json({ status: 'success' });
}));

export default router;
