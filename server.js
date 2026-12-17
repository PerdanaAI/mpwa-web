import fs from 'fs';
import http from 'http';
import https from 'https';
import express from 'express';
import { Server } from 'socket.io';
import { config, paths } from './server/config.js';
import { db } from './server/database/index.js';
import { listConnectedDevices } from './server/database/model.js';
import { requireInternalKey } from './server/lib/auth.js';
import lib from './server/lib/index.js';
import router from './server/router/index.js';
import { registerSocketServer } from './server/socket.js';
import { init as initPlugins, reload as reloadPlugins, getPluginModules, bootPlugins, enabledPlugins } from './server/pluginLoader.js';
import * as wa from './server/whatsapp.js';

globalThis.log = lib.log;

const log = lib.log.child({ module: 'server' });

const app = express();
app.disable('x-powered-by');

const server = config.useSsl
  ? https.createServer({ key: fs.readFileSync(paths.privateKey), cert: fs.readFileSync(paths.certificate) }, app)
  : http.createServer(app);

const io = new Server(server, {
  pingInterval: 25000,
  pingTimeout: 10000,
  maxHttpBufferSize: 64 * 1024 * 1024,
});

wa.setSocketIO(io);
registerSocketServer(io);

app.use((req, res, next) => {
  res.set('Cache-Control', 'no-store');
  res.set('X-Content-Type-Options', 'nosniff');
  req.io = io;
  next();
});

app.use(express.urlencoded({ extended: false, limit: config.bodyLimit, parameterLimit: 100000 }));
app.use(express.json({ limit: config.bodyLimit }));

app.use(router);

let pluginRouter = express.Router();
app.use((req, res, next) => pluginRouter(req, res, next));

const rebuildPluginRouter = async () => {
  const next = express.Router();
  for (const { module } of await getPluginModules('route')) {
    const register = module.default ?? module.register;
    if (typeof register === 'function') register(next);
  }
  pluginRouter = next;
};

app.post('/backend-reload-plugins', requireInternalKey, async (req, res) => {
  try {
    const result = await reloadPlugins({ io, app, server, rebuildPluginRouter });
    sealApp();
    res.json({ status: 'success', ...result });
  } catch (error) {
    log.error({ message: error.message }, 'plugin reload failed');
    res.status(500).json({ status: 'error', message: error.message });
  }
});

const notFoundHandler = (req, res) => res.status(404).json({ status: false, message: 'Not found' });

const errorHandler = (error, req, res, next) => {
  log.error({ path: req.path, message: error.message }, 'request failed');
  if (res.headersSent) return next(error);
  return res.status(error.status || 500).json({ status: false, message: 'Internal server error' });
};

app.use(notFoundHandler);
app.use(errorHandler);

const sealApp = () => {
  const stack = app.router.stack;
  const closing = stack.filter((layer) => layer.handle === notFoundHandler || layer.handle === errorHandler);
  app.router.stack = [...stack.filter((layer) => !closing.includes(layer)), ...closing];
};

const shutdown = (signal) => {
  log.info({ signal }, 'shutting down');
  io.close();
  server.close(() => db.end(() => process.exit(0)));
  setTimeout(() => process.exit(0), 5000).unref();
};

process.on('SIGINT', () => shutdown('SIGINT'));
process.on('SIGTERM', () => shutdown('SIGTERM'));
process.on('unhandledRejection', (reason) => log.error({ reason: String(reason?.stack ?? reason) }, 'unhandled rejection'));
process.on('uncaughtException', (error) => log.error({ message: error.message, stack: error.stack }, 'uncaught exception'));

const start = async () => {
  if (!config.appKey) {
    console.error('APP_KEY is missing in .env. Protected endpoints are disabled until it is configured.');
  }

  await initPlugins();
  await rebuildPluginRouter();
  await bootPlugins([...enabledPlugins], { io, app, server });
  sealApp();

  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(config.port, () => {
      server.off('error', reject);
      resolve();
    });
  });
  console.log(`MPWA server is listening on port ${config.port}${config.useSsl ? ' (https)' : ''}`);

  try {
    await wa.restoreConnectedDevices(await listConnectedDevices());
  } catch (error) {
    log.error({ message: error.message }, 'could not restore connected devices');
  }
};

start().catch((error) => {
  if (error.code === 'EADDRINUSE') {
    console.error(`Port ${config.port} is already in use. Another MPWA server is probably running; stop it first so only one instance connects to WhatsApp.`);
  } else {
    console.error('Failed to start the server:', error);
  }
  process.exit(1);
});
