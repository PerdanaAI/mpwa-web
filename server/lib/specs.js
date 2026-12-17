import { OSUtils } from 'node-os-utils';

const osu = new OSUtils();
const STATS_INTERVAL_MS = 2000;

let cpuCores = null;
let cpuModel = null;

osu.cpu
  .info()
  .then((info) => {
    if (info.success) {
      cpuCores = info.data.cores;
      cpuModel = info.data.model;
    }
  })
  .catch(() => {});

const toMb = (bytes) => Math.round((bytes || 0) / (1024 * 1024));

const sendStats = async (socket) => {
  try {
    const [cpu, memory] = await Promise.all([osu.cpu.usage(), osu.memory.info()]);
    const memoryData = memory.success ? memory.data : {};
    socket.emit('serverStats', {
      cpu: (cpu.success ? cpu.data : 0).toFixed(2),
      ram_total: toMb(memoryData.total?.bytes),
      ram_used: toMb(memoryData.used?.bytes),
      ram_free: toMb(memoryData.free?.bytes),
      cpu_name: cpuCores,
      cpu_model: cpuModel,
    });
  } catch {}
};

const init = (socket) => {
  if (socket.data.specsTimer) return;
  sendStats(socket);
  socket.data.specsTimer = setInterval(() => sendStats(socket), STATS_INTERVAL_MS);
  socket.on('disconnect', () => clearInterval(socket.data.specsTimer));
};

export { init };
