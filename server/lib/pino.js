import pino from 'pino';
import { config } from '../config.js';

const SUPPRESSED = ['native flow buttons break WhatsApp grouping rules'];

const logger = pino({
  level: config.logLevel,
  hooks: {
    logMethod(args, method) {
      const message = typeof args[0] === 'string' ? args[0] : args[1];
      if (typeof message === 'string' && SUPPRESSED.some((text) => message.startsWith(text))) return;
      return method.apply(this, args);
    },
  },
});

export default logger;
