import fs from 'fs';
import os from 'os';
import path from 'path';
import axios from 'axios';
import mime from 'mime-types';
import { ulid } from 'ulid';
import { assertUrl, guardedRequestOptions } from './netguard.js';

const MAX_BYTES = (Number.parseInt(process.env.NODE_MAX_MEDIA_MB, 10) || 100) * 1024 * 1024;

let sharpModule = null;

const loadSharp = async () => {
  if (sharpModule !== null) return sharpModule || null;
  try {
    sharpModule = (await import('sharp')).default;
  } catch {
    sharpModule = false;
  }
  return sharpModule || null;
};

const safeName = (value) => {
  const base = path.basename(String(value ?? '')).replace(/[\x00-\x1f<>:"/\\|?*]/g, '_').trim();
  return base || 'file';
};

const nameFromUrl = (url) => {
  try {
    return safeName(decodeURIComponent(path.basename(new URL(url).pathname)));
  } catch {
    return 'file';
  }
};

const downloadToTemp = async (rawUrl) => {
  const url = assertUrl(rawUrl, 'media');
  const response = await axios.get(url.toString(), {
    ...guardedRequestOptions('media'),
    responseType: 'stream',
    timeout: 30000,
    headers: { 'User-Agent': 'Mozilla/5.0 (compatible; MPWA/16)', Accept: '*/*' },
    validateStatus: (status) => status >= 200 && status < 300,
  });

  const declared = Number(response.headers['content-length']);
  if (Number.isFinite(declared) && declared > MAX_BYTES) {
    response.data.destroy();
    throw new Error('File is too large');
  }

  const filePath = path.join(os.tmpdir(), `mpwa-${ulid()}`);
  const output = fs.createWriteStream(filePath);
  let received = 0;

  await new Promise((resolve, reject) => {
    response.data.on('data', (chunk) => {
      received += chunk.length;
      if (received > MAX_BYTES) {
        response.data.destroy(new Error('File is too large'));
      }
    });
    response.data.on('error', reject);
    output.on('error', reject);
    output.on('finish', resolve);
    response.data.pipe(output);
  }).catch(async (error) => {
    await fs.promises.rm(filePath, { force: true });
    throw error;
  });

  const headerType = String(response.headers['content-type'] || '').split(';')[0].trim().toLowerCase();
  const detected = mime.lookup(url.pathname) || null;
  const mimetype = headerType && headerType !== 'application/octet-stream' ? headerType : detected || headerType || 'application/octet-stream';

  return {
    filePath,
    mimetype,
    fileName: nameFromUrl(url.toString()),
    size: received,
    cleanup: () => fs.promises.rm(filePath, { force: true }).catch(() => {}),
  };
};

const readRemoteBuffer = async (rawUrl) => {
  const source = await downloadToTemp(rawUrl);
  try {
    return { buffer: await fs.promises.readFile(source.filePath), mimetype: source.mimetype, fileName: source.fileName };
  } finally {
    await source.cleanup();
  }
};

const toJpeg = async (buffer) => {
  const sharp = await loadSharp();
  if (!sharp) return buffer;
  return sharp(buffer).jpeg({ quality: 90 }).toBuffer();
};

const toSticker = async (buffer, mimetype) => {
  if (mimetype === 'image/webp') return buffer;
  const sharp = await loadSharp();
  if (!sharp) throw new Error('Image processing is unavailable on this server');
  const options = { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } };
  try {
    return await sharp(buffer, { animated: true }).resize(512, 512, options).webp({ quality: 60 }).toBuffer();
  } catch {
    return sharp(buffer).resize(512, 512, options).webp({ quality: 60 }).toBuffer();
  }
};

const prepareImageSource = async (rawUrl) => {
  const source = await downloadToTemp(rawUrl);
  if (source.mimetype !== 'image/webp') {
    return { media: { url: source.filePath }, mimetype: source.mimetype, fileName: source.fileName, cleanup: source.cleanup };
  }
  try {
    const buffer = await toJpeg(await fs.promises.readFile(source.filePath));
    return { media: buffer, mimetype: 'image/jpeg', fileName: source.fileName.replace(/\.webp$/i, '.jpg'), cleanup: source.cleanup };
  } catch (error) {
    await source.cleanup();
    throw error;
  }
};

export { downloadToTemp, readRemoteBuffer, prepareImageSource, toSticker, toJpeg, safeName, nameFromUrl, loadSharp };
