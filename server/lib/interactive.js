import { ulid } from 'ulid';
import { prepareImageSource } from './media.js';
import { randomizeText } from './template.js';

const BUTTON_TYPES = new Set(['reply', 'url', 'call', 'copy']);

const text = (value, fallback = '') => (value === undefined || value === null ? fallback : String(value));

const readButtonSpec = (raw) => {
  const nested = raw?.buttonText?.displayText;
  const spec = nested && typeof nested === 'object' ? nested : raw;
  const type = BUTTON_TYPES.has(spec?.type) ? spec.type : 'reply';
  const label = typeof nested === 'string' ? nested : text(spec?.displayText ?? spec?.text ?? raw?.displayText);
  return {
    type,
    label,
    id: raw?.buttonId ?? raw?.id ?? spec?.id,
    url: spec?.url ?? raw?.url,
    phoneNumber: spec?.phoneNumber ?? raw?.phoneNumber,
    copyCode: spec?.copyCode ?? spec?.copyText ?? raw?.copyCode,
  };
};

const toNativeButton = (raw) => {
  const spec = readButtonSpec(raw);
  const label = randomizeText(spec.label);
  switch (spec.type) {
    case 'url':
      return { type: 'cta_url', text: label, url: text(spec.url), merchantUrl: text(spec.url) };
    case 'call':
      return { type: 'cta_call', text: label, phoneNumber: text(spec.phoneNumber) };
    case 'copy':
      return { type: 'cta_copy', text: label, code: text(spec.copyCode) };
    default:
      return { type: 'quick_reply', text: label, id: text(spec.id, ulid()) };
  }
};

const toNativeSections = (sections) =>
  (Array.isArray(sections) ? sections : [])
    .map((section) => ({
      title: randomizeText(text(section?.title)),
      rows: (Array.isArray(section?.rows) ? section.rows : []).map((row) => ({
        id: text(row?.rowId ?? row?.id, ulid()),
        title: randomizeText(text(row?.title)),
        description: randomizeText(text(row?.description)),
        header: text(row?.header),
      })),
    }))
    .filter((section) => section.rows.length > 0);

const buildHeader = async (imageUrl, title) => {
  if (imageUrl) {
    const image = await prepareImageSource(imageUrl);
    return { header: { image: image.media }, cleanup: image.cleanup };
  }
  if (title) return { header: { title }, cleanup: null };
  return { header: undefined, cleanup: null };
};

const withDefault = (body) => (body && String(body).trim() !== '' ? body : '​');

const buildButtonContent = async ({ buttons, body: rawBody, footer: rawFooter, image }) => {
  const body = randomizeText(text(rawBody));
  const footer = randomizeText(text(rawFooter));
  const nativeButtons = (Array.isArray(buttons) ? buttons : []).map(toNativeButton);
  if (nativeButtons.length === 0) throw new Error('At least one button is required');
  const { header, cleanup } = await buildHeader(image);
  return {
    cleanup,
    content: {
      interactive: {
        ...(header ? { header } : {}),
        body: withDefault(body),
        ...(footer ? { footer } : {}),
        nativeFlow: { buttons: nativeButtons },
      },
    },
  };
};

const buildListContent = async ({ sections, body: rawBody, footer: rawFooter, title, buttonText, image }) => {
  const body = randomizeText(text(rawBody));
  const footer = randomizeText(text(rawFooter));
  const nativeSections = toNativeSections(sections);
  if (nativeSections.length === 0) throw new Error('At least one list row is required');
  const heading = title ? randomizeText(String(title)) : '';
  const { header, cleanup } = await buildHeader(image, image ? '' : heading);
  const bodyText = image && heading ? `*${heading}*\n${text(body)}` : text(body);
  return {
    cleanup,
    content: {
      interactive: {
        ...(header ? { header } : {}),
        body: withDefault(bodyText),
        ...(footer ? { footer } : {}),
        nativeFlow: {
          buttons: [{ type: 'single_select', title: randomizeText(text(buttonText, 'Select')), sections: nativeSections }],
        },
      },
    },
  };
};

const parseStoredButtons = (message) => ({
  buttons: message.buttons,
  body: message.text ?? message.caption ?? '',
  footer: message.footer,
  image: message.image?.url ?? null,
});

const parseStoredList = (message) => ({
  sections: message.sections,
  body: message.text ?? message.caption ?? '',
  footer: message.footer,
  title: message.title,
  buttonText: message.buttonText,
  image: message.image?.url ?? null,
});

export { buildButtonContent, buildListContent, parseStoredButtons, parseStoredList };
