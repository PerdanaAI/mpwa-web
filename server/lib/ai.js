import fs from 'fs/promises';
import path from 'path';
import axios from 'axios';
import { GoogleGenAI } from '@google/genai';
import { config, rootDir } from '../config.js';

const SESSION_LIMIT = 500;
const SESSION_TTL_MS = 60 * 60 * 1000;
const BEXA_HISTORY_LIMIT = 10;
const bexaDir = path.join(rootDir, 'storage', 'app', 'bexa-conversations');

const geminiSessions = new Map();

const pruneSessions = () => {
  const now = Date.now();
  for (const [key, entry] of geminiSessions) {
    if (now - entry.touched > SESSION_TTL_MS) geminiSessions.delete(key);
  }
  while (geminiSessions.size > SESSION_LIMIT) {
    geminiSessions.delete(geminiSessions.keys().next().value);
  }
};

const clearChatSession = () => geminiSessions.clear();

const escapeRegExp = (value) => String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

const stripName = (content, name) => content.replace(new RegExp(`\\s*${escapeRegExp(name)}\\s*`, 'g'), '').trim();

const parseModels = (raw) => {
  if (!raw) return {};
  if (typeof raw === 'object') return raw;
  try {
    return JSON.parse(raw) || {};
  } catch {
    return {};
  }
};

const pickModel = (device, provider, fallback) => parseModels(device.llm_models)[provider] || fallback;

const textReply = (text) => ({ text: String(text ?? '').trim(), quoted: false });

const openAiCompatible = async ({ url, key, model, system, command, image }) => {
  const userContent = image
    ? [
        { type: 'text', text: command },
        { type: 'image_url', image_url: { url: `data:image/jpeg;base64,${image}` } },
      ]
    : command;
  const messages = [...(system ? [{ role: 'system', content: system }] : []), { role: 'user', content: userContent }];
  const { data } = await axios.post(
    url,
    { model, messages, max_tokens: config.ai.maxTokens },
    {
      headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${key}` },
      timeout: config.ai.requestTimeoutMs,
    }
  );
  return textReply(data?.choices?.[0]?.message?.content);
};

const askChatgpt = ({ device, command, image, system }) =>
  openAiCompatible({
    url: config.ai.chatgptUrl,
    key: device.chatgpt_api,
    model: pickModel(device, 'chatgpt', config.ai.chatgptModel),
    system,
    command,
    image,
  });

const askGroq = ({ device, command, image, system }) =>
  openAiCompatible({
    url: config.ai.groqUrl,
    key: device.groq_api,
    model: pickModel(device, 'groq', config.ai.groqModel),
    system,
    command,
    image,
  });

const askDeepseek = ({ device, command, image, system }) =>
  openAiCompatible({
    url: config.ai.deepseekUrl,
    key: device.deepseek_api,
    model: pickModel(device, 'deepseek', config.ai.deepseekModel),
    system,
    command,
    image,
  });

const askDalle = async ({ device, command }) => {
  const { data } = await axios.post(
    config.ai.dalleUrl,
    { prompt: command, n: 1, size: config.ai.dalleSize },
    {
      headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${device.dalle_api}` },
      timeout: config.ai.requestTimeoutMs,
    }
  );
  const url = data?.data?.[0]?.url;
  return url ? { type: 'image', url, quoted: false } : false;
};

const askClaude = async ({ device, command, image, system }) => {
  const content = image
    ? [
        { type: 'text', text: command },
        { type: 'image', source: { type: 'base64', media_type: 'image/jpeg', data: image } },
      ]
    : command;
  const { data } = await axios.post(
    config.ai.claudeUrl,
    {
      model: pickModel(device, 'claude', config.ai.claudeModel),
      max_tokens: config.ai.maxTokens,
      messages: [{ role: 'user', content }],
      ...(system ? { system } : {}),
    },
    {
      headers: {
        'Content-Type': 'application/json',
        'x-api-key': device.claude_api,
        'anthropic-version': '2023-06-01',
      },
      timeout: config.ai.requestTimeoutMs,
    }
  );
  const part = data?.content?.find((item) => item.type === 'text');
  return part ? textReply(part.text) : false;
};

const askGemini = async ({ device, command, image, system, sessionKey }) => {
  const ai = new GoogleGenAI({ apiKey: device.gemini_api });
  const model = pickModel(device, 'gemini', config.ai.geminiModel);
  const generation = { maxOutputTokens: config.ai.maxTokens, temperature: 0.9, topP: 0.8, topK: 40 };
  const parts = [{ text: command }];
  if (image) parts.push({ inlineData: { mimeType: 'image/jpeg', data: image } });

  if (image) {
    const response = await ai.models.generateContent({
      model,
      contents: parts,
      config: { systemInstruction: system, ...generation },
    });
    return textReply(response.text);
  }

  pruneSessions();
  let entry = geminiSessions.get(sessionKey);
  if (!entry) {
    entry = { chat: ai.chats.create({ model, config: { systemInstruction: system, ...generation } }), touched: 0 };
    geminiSessions.set(sessionKey, entry);
  }
  entry.touched = Date.now();
  const response = await entry.chat.sendMessage({ message: parts });
  return textReply(response.text);
};

const readBexaHistory = async (file) => {
  try {
    return JSON.parse(await fs.readFile(file, 'utf8'));
  } catch {
    return [];
  }
};

const askBexa = async ({ device, command, image, from }) => {
  await fs.mkdir(bexaDir, { recursive: true });
  const file = path.join(bexaDir, `${String(device.body).replace(/\D/g, '')}_${String(from).replace(/\D/g, '')}.json`);
  let history = await readBexaHistory(file);

  const prompt = typeof command === 'string' ? command.trim() : '';
  if (prompt) {
    history = [...history, { role: 'user', content: prompt }].slice(-BEXA_HISTORY_LIMIT);
    await fs.writeFile(file, JSON.stringify(history), 'utf8');
  }

  const form = new FormData();
  history.forEach((message, index) => {
    form.append(`messages[${index}][role]`, message.role);
    form.append(`messages[${index}][content]`, message.content);
  });
  form.append('from', from || '');
  form.append('device', JSON.stringify(device));
  if (image) form.append('file', new Blob([Buffer.from(image, 'base64')], { type: 'image/jpeg' }), 'file.jpg');

  const { data } = await axios.post(config.ai.bexaUrl, form, {
    headers: { Authorization: `Bearer ${device.bexa_api_key}` },
    timeout: config.ai.requestTimeoutMs,
  });

  const answer = data?.results?.[0]?.message?.content;
  if (!answer) return false;
  history = [...history, { role: 'assistant', content: String(answer) }].slice(-BEXA_HISTORY_LIMIT);
  await fs.writeFile(file, JSON.stringify(history), 'utf8');
  return textReply(answer);
};

const PROVIDERS = [
  { key: 'gemini', api: 'gemini_api', name: 'gemini_name', ask: askGemini },
  { key: 'chatgpt', api: 'chatgpt_api', name: 'chatgpt_name', ask: askChatgpt },
  { key: 'dalle', api: 'dalle_api', name: 'dalle_name', ask: askDalle },
  { key: 'claude', api: 'claude_api', name: 'claude_name', ask: askClaude },
  { key: 'groq', api: 'groq_api', name: 'groq_name', ask: askGroq },
  { key: 'deepseek', api: 'deepseek_api', name: 'deepseek_name', ask: askDeepseek },
];

const hasAnyProvider = (device) => PROVIDERS.some((provider) => device[provider.api]);

const selectProvider = (device, rawText, command) => {
  if (Number(device.typebot) === 1) {
    const provider = PROVIDERS.find((item) => device[item.api]);
    return provider ? { provider, command } : null;
  }
  if (Number(device.typebot) === 2) {
    const haystack = String(rawText || '').toLowerCase();
    const provider = PROVIDERS.find((item) => device[item.api] && device[item.name] && haystack.includes(String(device[item.name]).toLowerCase()));
    return provider ? { provider, command: stripName(command, String(device[provider.name]).toLowerCase()) } : null;
  }
  return null;
};

const canHandle = (device, rawText) => {
  const mode = Number(device.typebot);
  if (mode === 3) return Boolean(device.bexa_api_key);
  if (mode === 1) return hasAnyProvider(device);
  if (mode === 2) return Boolean(selectProvider(device, rawText, ''));
  return false;
};

const generateReply = async ({ device, rawText, command, image, from, deviceToken }) => {
  const mode = Number(device.typebot);

  if (mode === 3) {
    if (!device.bexa_api_key) return null;
    return askBexa({ device, command, image, from });
  }

  if ((mode !== 1 && mode !== 2) || !hasAnyProvider(device)) return null;

  const selected = selectProvider(device, rawText, command);
  if (!selected) return null;

  return selected.provider.ask({
    device,
    command: selected.command,
    image,
    from,
    system: device.system_instructions || '',
    sessionKey: `${deviceToken}:${from}`,
  });
};

export { canHandle, generateReply, clearChatSession, hasAnyProvider };
