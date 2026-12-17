import crypto from 'crypto';
import { config } from '../config.js';

const derive = (label) => crypto.createHmac('sha256', config.appKey).update(label).digest('hex');

const internalKey = config.appKey ? derive('mpwa-node-internal') : null;
const socketKey = config.appKey ? derive('mpwa-socket') : null;

const safeEqual = (a, b) => {
  const left = Buffer.from(String(a ?? ''));
  const right = Buffer.from(String(b ?? ''));
  return left.length === right.length && crypto.timingSafeEqual(left, right);
};

const requireInternalKey = (req, res, next) => {
  if (!internalKey) {
    return res.status(503).json({ status: false, message: 'Server is not configured: APP_KEY is missing' });
  }
  if (safeEqual(req.get('x-mpwa-key'), internalKey)) return next();
  return res.status(401).json({ status: false, message: 'Unauthorized' });
};

const verifySocketToken = (token) => {
  if (!socketKey || typeof token !== 'string') return null;
  const [payload, signature] = token.split('.');
  if (!payload || !signature) return null;
  const expected = crypto.createHmac('sha256', socketKey).update(payload).digest('hex');
  if (!safeEqual(signature, expected)) return null;
  try {
    const data = JSON.parse(Buffer.from(payload, 'base64url').toString('utf8'));
    if (!data?.uid || !data?.exp || data.exp < Math.floor(Date.now() / 1000)) return null;
    return { userId: Number(data.uid), isAdmin: data.adm === 1 };
  } catch {
    return null;
  }
};

const socketAuthMiddleware = (socket, next) => {
  const identity = verifySocketToken(socket.handshake.auth?.token);
  socket.data.userId = identity?.userId ?? null;
  socket.data.isAdmin = identity?.isAdmin ?? false;
  return next();
};

export { requireInternalKey, verifySocketToken, socketAuthMiddleware, safeEqual };
