import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import dotenv from 'dotenv';

const rootDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

dotenv.config({ path: path.join(rootDir, '.env'), quiet: true });

const toInt = (value, fallback) => {
  const parsed = Number.parseInt(value, 10);
  return Number.isFinite(parsed) ? parsed : fallback;
};

const paths = {
  root: rootDir,
  credentials: path.join(rootDir, 'credentials'),
  public: path.join(rootDir, 'public'),
  uploads: path.join(rootDir, 'public', 'storage', 'images'),
  profiles: path.join(rootDir, 'public', 'storage', 'images', 'profile'),
  plugins: path.join(rootDir, 'plugins'),
  certificate: path.join(rootDir, 'cert.pem'),
  privateKey: path.join(rootDir, 'key.pem'),
};

const config = {
  port: toInt(process.env.PORT_NODE, 3000),
  appKey: process.env.APP_KEY || '',
  logLevel: process.env.NODE_LOG_LEVEL || 'warn',
  useSsl: process.env.NODE_SSL !== 'false' && fs.existsSync(paths.certificate) && fs.existsSync(paths.privateKey),
  allowedOrigins: (process.env.NODE_ALLOWED_ORIGINS || '')
    .split(',')
    .map((origin) => origin.trim())
    .filter(Boolean),
  bodyLimit: process.env.NODE_BODY_LIMIT || '50mb',
  db: {
    host: process.env.DB_HOST || 'localhost',
    port: toInt(process.env.DB_PORT, 3306),
    user: process.env.DB_USERNAME,
    password: process.env.DB_PASSWORD,
    database: process.env.DB_DATABASE,
    connectionLimit: toInt(process.env.DB_POOL_SIZE, 10),
  },
  ai: {
    chatgptUrl: process.env.CHATGPT_URL || 'https://api.openai.com/v1/chat/completions',
    chatgptModel: process.env.CHATGPT_MODEL || 'gpt-4o-mini',
    geminiModel: process.env.GEMINI_MODEL || 'gemini-2.5-flash-lite',
    claudeUrl: process.env.CLAUDE_URL || 'https://api.anthropic.com/v1/messages',
    claudeModel: process.env.CLAUDE_MODEL || 'claude-sonnet-4-5',
    dalleUrl: process.env.DALLE_URL || 'https://api.openai.com/v1/images/generations',
    dalleSize: process.env.DALLE_SIZE || '1024x1024',
    groqUrl: 'https://api.groq.com/openai/v1/chat/completions',
    groqModel: 'llama-3.3-70b-versatile',
    deepseekUrl: 'https://api.deepseek.com/chat/completions',
    deepseekModel: 'deepseek-v4-flash',
    bexaUrl: process.env.BEXA_URL || '',
    maxTokens: 1024,
    requestTimeoutMs: 60000,
  },
};

export { config, paths, rootDir };
