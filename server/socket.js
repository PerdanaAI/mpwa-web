import { socketAuthMiddleware } from './lib/auth.js';
import { init as specsInit } from './lib/specs.js';
import { userOwnsDevice } from './database/model.js';
import { getPluginModules } from './pluginLoader.js';
import * as wa from './whatsapp.js';
import logger from './lib/pino.js';

const log = logger.child({ module: 'socket' });

const asToken = (payload) => String(typeof payload === 'object' && payload ? payload.token ?? payload.body ?? '' : payload ?? '');

const ownedDevice = (socket, handler) => async (payload) => {
  const token = asToken(payload);
  try {
    if (!wa.isValidToken(token) || !(await userOwnsDevice(socket.data.userId, token))) {
      return socket.emit('Unauthorized', { token });
    }
    return await handler(token);
  } catch (error) {
    log.warn({ token, message: error.message }, 'socket handler failed');
  }
};

const registerSocketServer = (io) => {
  io.use(socketAuthMiddleware);

  io.on('connection', async (socket) => {
    if (socket.data.userId) socket.join(`account:${socket.data.userId}`);

    socket.on('specs', () => socket.data.isAdmin && specsInit(socket));
    socket.on('StartConnection', ownedDevice(socket, (token) => wa.connectToWhatsApp(token, socket)));
    socket.on('ConnectViaCode', ownedDevice(socket, (token) => wa.connectToWhatsApp(token, socket, true)));
    socket.on('LogoutDevice', ownedDevice(socket, (token) => wa.deleteCredentials(token, socket)));

    const plugins = await getPluginModules('server');
    for (const { slug, module } of plugins) {
      if (typeof module.onConnection !== 'function') continue;
      try {
        module.onConnection(socket, io);
      } catch (error) {
        log.warn({ slug, message: error.message }, 'plugin connection hook failed');
      }
    }
  });
};

export { registerSocketServer };
