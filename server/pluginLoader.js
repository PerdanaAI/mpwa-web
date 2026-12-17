import fs from 'fs';
import path from 'path';
import { pathToFileURL } from 'url';
import { paths } from './config.js';
import { dbQuery } from './database/index.js';
import logger from './lib/pino.js';

const log = logger.child({ module: 'plugins' });

const SLUG_PATTERN = /^[a-z0-9][a-z0-9_-]{0,62}$/;

let enabledPlugins = [];

const stamps = new Map();
const loaded = new Map();

const pluginDir = (slug) => path.join(paths.plugins, slug);

const computeStamp = (slug) => {
  const root = path.join(pluginDir(slug), 'nodejs');
  if (!fs.existsSync(root)) return '0';
  let newest = 0;
  let count = 0;
  for (const entry of fs.readdirSync(root, { recursive: true, withFileTypes: true })) {
    if (!entry.isFile()) continue;
    count += 1;
    newest = Math.max(newest, fs.statSync(path.join(entry.parentPath ?? entry.path, entry.name)).mtimeMs);
  }
  return `${Math.floor(newest)}-${count}`;
};

const createContext = (slug) => ({
  slug,
  dir: pluginDir(slug),
  isEnabled: () => enabledPlugins.includes(slug),
  load: (relativePath) => {
    const target = path.resolve(pluginDir(slug), 'nodejs', relativePath);
    if (!target.startsWith(path.join(pluginDir(slug), 'nodejs') + path.sep)) {
      throw new Error('Plugin files must live inside the nodejs directory');
    }
    return import(`${pathToFileURL(target).href}?v=${stamps.get(slug) ?? '0'}`);
  },
});

const readEnabled = async () => {
  try {
    const rows = await dbQuery('SELECT slug FROM plugins WHERE is_enabled = 1');
    return rows.map((row) => row.slug).filter((slug) => SLUG_PATTERN.test(slug) && fs.existsSync(pluginDir(slug)));
  } catch {
    return [];
  }
};

const refreshStamps = () => {
  stamps.clear();
  for (const slug of enabledPlugins) stamps.set(slug, computeStamp(slug));
};

const importHook = async (slug, hookName) => {
  const file = path.join(pluginDir(slug), 'nodejs', `${hookName}.js`);
  if (!fs.existsSync(file)) return null;
  try {
    const module = await import(`${pathToFileURL(file).href}?v=${stamps.get(slug) ?? '0'}`);
    if (typeof module.setup === 'function') await module.setup(createContext(slug));
    return module;
  } catch (error) {
    const missing = /Cannot find package '([^']+)'/.exec(error.message)?.[1];
    log.error(
      { slug, hookName, message: error.message, ...(missing ? { hint: `Install the missing package with: npm install ${missing}` } : {}) },
      'plugin hook failed to load'
    );
    return null;
  }
};

const getPluginModules = async (hookName) => {
  const modules = [];
  for (const slug of enabledPlugins) {
    if (!loaded.has(slug)) loaded.set(slug, new Map());
    const cache = loaded.get(slug);
    if (!cache.has(hookName)) cache.set(hookName, importHook(slug, hookName));
    const module = await cache.get(hookName);
    if (module) modules.push({ slug, module });
  }
  return modules;
};

const dispose = async (slug) => {
  const cache = loaded.get(slug);
  loaded.delete(slug);
  if (!cache) return;
  for (const pending of cache.values()) {
    const module = await pending;
    if (typeof module?.teardown === 'function') {
      try {
        await module.teardown();
      } catch (error) {
        log.warn({ slug, message: error.message }, 'plugin teardown failed');
      }
    }
  }
};

const invoke = async (modules, fnName, args, onResult) => {
  for (const { slug, module } of modules) {
    if (typeof module[fnName] !== 'function') continue;
    try {
      const result = await module[fnName](...args);
      if (onResult && onResult(result)) return true;
    } catch (error) {
      log.warn({ slug, fnName, message: error.message }, 'plugin hook error');
    }
  }
  return false;
};

const callHook = async (hookName, fnName, ...args) => {
  await invoke(await getPluginModules(hookName), fnName, args);
};

const callHookForSlugs = async (hookName, fnName, slugs, ...args) => {
  const modules = (await getPluginModules(hookName)).filter(({ slug }) => slugs.includes(slug));
  await invoke(modules, fnName, args);
};

const callHookUntilHandled = async (hookName, fnName, ...args) =>
  invoke(await getPluginModules(hookName), fnName, args, (result) => result === true);

const callHookCollect = async (hookName, fnName, ...args) => {
  const results = [];
  await invoke(await getPluginModules(hookName), fnName, args, (result) => {
    if (result !== undefined) results.push(result);
    return false;
  });
  return results;
};

const init = async () => {
  enabledPlugins = await readEnabled();
  refreshStamps();
};

const bootPlugins = async (slugs, { io, app, server }) => {
  if (slugs.length === 0) return;
  await callHookForSlugs('chat', 'setIO', slugs, io);
  await callHookForSlugs('server', 'onInit', slugs, { io, app, server });
  const sockets = io?.sockets?.sockets;
  if (!sockets) return;
  for (const socket of sockets.values()) {
    await callHookForSlugs('server', 'onConnection', slugs, socket, io);
  }
};

const reload = async ({ io, app, server, rebuildPluginRouter }) => {
  const previous = [...enabledPlugins];
  const previousStamps = new Map(stamps);

  enabledPlugins = await readEnabled();
  refreshStamps();

  const added = enabledPlugins.filter((slug) => !previous.includes(slug));
  const removed = previous.filter((slug) => !enabledPlugins.includes(slug));
  const changed = enabledPlugins.filter((slug) => previous.includes(slug) && previousStamps.get(slug) !== stamps.get(slug));

  for (const slug of [...removed, ...changed]) await dispose(slug);

  await rebuildPluginRouter();
  await bootPlugins([...added, ...changed], { io, app, server });

  log.info({ added, removed, changed }, 'plugins reloaded');
  return { newPlugins: added, removedPlugins: removed, updatedPlugins: changed };
};

export {
  init,
  reload,
  dispose,
  bootPlugins,
  getPluginModules,
  callHook,
  callHookForSlugs,
  callHookUntilHandled,
  callHookCollect,
  enabledPlugins,
};
