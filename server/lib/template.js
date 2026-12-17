import { randomInt } from 'crypto';

const randomLetters = (length) => Array.from({ length }, () => String.fromCharCode(97 + randomInt(26))).join('');
const randomDigits = (length) => Array.from({ length }, () => randomInt(10)).join('');

const randomizeText = (text) => {
  if (typeof text !== 'string') return '';
  return text.replace(/{([^{}]*)}/g, (match, content) => {
    const token = content.toLowerCase();
    if (token === 'random_text') return randomLetters(4);
    if (token === 'random_num') return randomDigits(4);
    if (content.includes('|')) {
      const parts = content.split('|');
      return parts[randomInt(parts.length)];
    }
    return match;
  });
};

const replaceName = (text, name) => (typeof text === 'string' ? text.replace(/{name}/g, name ?? '') : text);

const appendFooter = (text, footer) => {
  const body = typeof text === 'string' ? text.trim() : '';
  const note = typeof footer === 'string' ? footer.trim() : '';
  if (body && note) return `${text}\n\n> _${footer}_`;
  if (note) return `> _${footer}_`;
  return text ?? '';
};

export { randomizeText, replaceName, appendFooter };
