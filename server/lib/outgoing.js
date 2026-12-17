import fs from 'fs';
import { downloadToTemp, prepareImageSource, readRemoteBuffer, toSticker, safeName } from './media.js';
import { buildButtonContent, buildListContent, parseStoredButtons, parseStoredList } from './interactive.js';
import { appendFooter, randomizeText } from './template.js';

const MEDIA_KINDS = new Set(['image', 'video', 'audio', 'document', 'sticker']);
const RAW_MEDIA_KEYS = ['image', 'video', 'audio', 'document', 'sticker'];

const truthy = (value) => value === true || value === 1 || value === '1' || value === 'true';

const withCaption = (spec) => {
  const caption = randomizeText(spec.caption ?? '');
  const footer = spec.footer ?? '';
  return String(footer).trim() !== '' || String(caption).trim() !== '' ? appendFooter(caption, footer) : '';
};

const isOpusOgg = async (filePath) => {
  const handle = await fs.promises.open(filePath, 'r');
  try {
    const { buffer, bytesRead } = await handle.read(Buffer.alloc(512), 0, 512, 0);
    const head = buffer.subarray(0, bytesRead).toString('latin1');
    return head.startsWith('OggS') && head.includes('OpusHead');
  } finally {
    await handle.close();
  }
};

const AUDIO_MIMETYPES = { 'audio/mp3': 'audio/mpeg', 'audio/x-m4a': 'audio/mp4', 'audio/m4a': 'audio/mp4', 'audio/x-wav': 'audio/wav' };

const resolveAudioMimetype = (mimetype) => {
  const type = String(mimetype || '').toLowerCase();
  return type.startsWith('audio/') ? AUDIO_MIMETYPES[type] || type : 'audio/mpeg';
};

const resolveMediaKind = (spec) => {
  if (typeof spec.type === 'string' && spec.url) {
    return { kind: MEDIA_KINDS.has(spec.type) ? spec.type : 'document', url: spec.url };
  }
  for (const key of RAW_MEDIA_KEYS) {
    if (spec[key]?.url) return { kind: key, url: spec[key].url };
  }
  return null;
};

const buildMedia = async (spec, { kind, url }) => {
  if (kind === 'sticker') {
    const { buffer, mimetype } = await readRemoteBuffer(url);
    return { content: { sticker: await toSticker(buffer, mimetype) }, cleanup: null, summary: 'Sticker', kind: 'sticker' };
  }

  const caption = withCaption(spec);
  const viewOnce = truthy(spec.viewonce ?? spec.viewOnce);

  if (kind === 'image') {
    const image = await prepareImageSource(url);
    return {
      content: { image: image.media, ...(caption ? { caption } : {}), ...(viewOnce ? { viewOnce: true } : {}) },
      cleanup: image.cleanup,
      summary: caption || 'Image',
      kind: 'image',
    };
  }

  const source = await downloadToTemp(url);

  if (kind === 'video') {
    return {
      content: { video: { url: source.filePath }, ...(caption ? { caption } : {}), ...(viewOnce ? { viewOnce: true } : {}) },
      cleanup: source.cleanup,
      summary: caption || 'Video',
      kind: 'video',
    };
  }

  if (kind === 'audio') {
    const voice = truthy(spec.ptt) && (await isOpusOgg(source.filePath));
    return {
      content: {
        audio: { url: source.filePath },
        ptt: voice,
        mimetype: voice ? 'audio/ogg; codecs=opus' : resolveAudioMimetype(source.mimetype),
      },
      cleanup: source.cleanup,
      summary: 'Audio',
      kind: 'audio',
    };
  }

  return {
    content: {
      document: { url: source.filePath },
      mimetype: source.mimetype,
      fileName: safeName(spec.filename || spec.fileName || source.fileName),
      ...(caption ? { caption } : {}),
    },
    cleanup: source.cleanup,
    summary: caption || 'Document',
    kind: 'document',
  };
};

const buildLocation = (location) => ({
  content: {
    location: {
      degreesLatitude: Number(location.degreesLatitude),
      degreesLongitude: Number(location.degreesLongitude),
    },
  },
  cleanup: null,
  summary: 'Location',
  kind: 'location',
});

const buildContacts = (contacts) => ({
  content: {
    contacts: {
      displayName: String(contacts.displayName ?? ''),
      contacts: (contacts.contacts ?? []).map((entry) => ({ vcard: String(entry.vcard ?? '') })),
    },
  },
  cleanup: null,
  summary: 'Contact',
  kind: 'vcard',
});

const buildPoll = (poll) => ({
  content: {
    poll: {
      name: String(poll.name ?? ''),
      values: (poll.values ?? []).map(String),
      selectableCount: Number(poll.selectableCount) || 1,
    },
  },
  cleanup: null,
  summary: 'Poll',
});

const buildProduct = async (spec) => {
  const product = { ...spec.product };
  let cleanup = null;
  if (product.productImage?.url) {
    const image = await prepareImageSource(product.productImage.url);
    product.productImage = image.media;
    cleanup = image.cleanup;
  }
  return {
    content: {
      product,
      businessOwnerJid: String(spec.businessOwnerJid ?? ''),
      caption: randomizeText(spec.caption ?? ''),
      title: String(spec.title ?? ''),
      footer: String(spec.footer ?? ''),
      media: true,
    },
    cleanup,
    summary: spec.title || 'Product',
  };
};

const buildText = (spec) => {
  const text = appendFooter(randomizeText(spec.text), spec.footer);
  return { content: { text }, cleanup: null, summary: text };
};

const describeInteractive = (content) => {
  const view = content.interactive;
  const buttons = (view.nativeFlow?.buttons ?? []).map((button) =>
    button.type === 'single_select'
      ? { type: 'list', text: button.title, sections: button.sections.map((section) => ({ title: section.title, rows: section.rows.map((row) => ({ title: row.title, description: row.description })) })) }
      : { type: button.type, text: button.text }
  );
  return { body: view.body === '\u200b' ? '' : view.body, footer: view.footer ?? '', title: view.header?.title ?? '', hasImage: Boolean(view.header?.image), buttons };
};

const buildContent = async (spec) => {
  if (!spec || typeof spec !== 'object') throw new Error('Empty message');

  if (Array.isArray(spec.buttons)) {
    const built = await buildButtonContent(parseStoredButtons(spec));
    return { ...built, summary: spec.text ?? spec.caption ?? 'Message', kind: 'interactive', interactive: describeInteractive(built.content) };
  }

  if (Array.isArray(spec.sections)) {
    const built = await buildListContent(parseStoredList(spec));
    return { ...built, summary: spec.text ?? spec.caption ?? 'Message', kind: 'interactive', interactive: describeInteractive(built.content) };
  }

  const media = resolveMediaKind(spec);
  if (media) return buildMedia(spec, media);

  if (spec.location) return buildLocation(spec.location);
  if (spec.contacts) return buildContacts(spec.contacts);
  if (spec.poll) return buildPoll(spec.poll);
  if (spec.product) return buildProduct(spec);

  if (typeof spec.text === 'string' && spec.text.trim() !== '') return buildText(spec);

  throw new Error('Unsupported message payload');
};

export { buildContent, truthy };
