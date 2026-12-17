import fs from 'fs';
import path from 'path';
import { prepareWAMessageMedia, generateWAMessageFromContent } from 'baileys';
import { ulid } from 'ulid';
import { downloadToTemp, prepareImageSource } from './media.js';
import { buildButtonContent, buildListContent } from './interactive.js';

const VIDEO_COVER = path.join(process.cwd(), 'public', 'images', 'video-cover.png');

const prepareMediaMessage = async (socket, options) => {
  let cleanup = null;
  try {
    const kind = options.mediatype;
    let content;
    let mimetype;
    let fileName = options.fileName;

    if (kind === 'image') {
      const image = await prepareImageSource(options.media);
      cleanup = image.cleanup;
      content = { image: image.media };
      mimetype = image.mimetype;
      fileName = fileName ?? image.fileName;
    } else {
      const file = await downloadToTemp(options.media);
      cleanup = file.cleanup;
      content = { [kind]: { url: file.filePath } };
      mimetype = file.mimetype;
      fileName = fileName ?? file.fileName;
    }

    const prepared = await prepareWAMessageMedia(content, { upload: socket.waUploadToServer });
    const key = `${kind}Message`;
    prepared[key].caption = options.caption;
    prepared[key].mimetype = mimetype;
    prepared[key].fileName = fileName;

    if (kind === 'video') {
      if (fs.existsSync(VIDEO_COVER)) prepared[key].jpegThumbnail = Uint8Array.from(fs.readFileSync(VIDEO_COVER));
      prepared[key].gifPlayback = false;
    }

    const userJid = socket.user.id.replace(/:\d+/, '');
    return await generateWAMessageFromContent('', { [key]: { ...prepared[key] } }, { userJid });
  } catch {
    return false;
  } finally {
    if (cleanup) await cleanup();
  }
};

class Button {
  constructor(data) {
    this.type = data.type || 'reply';
    this.displayText = data.displayText || '';
    this.id = data.id;
    this.url = data.url;
    this.copyCode = data.copyCode;
    this.phoneNumber = data.phoneNumber;
    if (this.type === 'reply' && !this.id) this.id = ulid();
  }

  get typeButton() {
    return { reply: 'quick_reply', copy: 'cta_copy', url: 'cta_url', call: 'cta_call' }[this.type];
  }

  toJSONString() {
    const payloads = {
      call: { display_text: this.displayText, phone_number: this.phoneNumber },
      reply: { display_text: this.displayText, id: this.id },
      copy: { display_text: this.displayText, copy_code: this.copyCode },
      url: { display_text: this.displayText, url: this.url, merchant_url: this.url },
    };
    return payloads[this.type] ? JSON.stringify(payloads[this.type]) : '';
  }
}

class Row {
  constructor(data) {
    Object.assign(this, data);
    if (!this.id) this.id = ulid(Date.now());
    if (!this.header) this.header = '';
  }
}

class ListSection {
  constructor(data) {
    Object.assign(this, data);
    this.rows = (data.rows || []).map((row) => new Row(row));
  }
}

class Section {
  constructor(data) {
    Object.assign(this, data);
    this.list = (data.list || []).map((item) => new ListSection(item));
  }

  toSectionsString() {
    return JSON.stringify({ title: this.buttonText, sections: this.list });
  }
}

const detachImage = async ({ content, cleanup }) => {
  const header = content.interactive?.header;
  if (header?.image?.url) header.image = await fs.promises.readFile(header.image.url);
  if (cleanup) await cleanup();
  return content;
};

const withImageFallback = async (build, image) => {
  if (image) {
    try {
      return await detachImage(await build(image));
    } catch {
    }
  }
  return detachImage(await build(null));
};

const formatButtonMsg = async (buttons, footerText, bodyText, sock, imageUrl) =>
  withImageFallback((image) => buildButtonContent({ buttons, body: bodyText, footer: footerText, image }), imageUrl || null);

const formatListMsg = async (sections, footerText, bodyText, sock, imageUrl) => {
  const list = Array.isArray(sections) ? sections : [];
  return withImageFallback(
    (image) =>
      buildListContent({
        sections: list.flatMap((section) => section.list || []),
        body: bodyText,
        footer: footerText,
        title: '',
        buttonText: list[0]?.buttonText || 'Select',
        image,
      }),
    imageUrl || null
  );
};

export { prepareMediaMessage, Button, Row, ListSection, Section, formatButtonMsg, formatListMsg };
