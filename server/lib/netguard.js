import dns from 'dns';
import net from 'net';
import http from 'http';
import https from 'https';

const hostOf = (value) => {
  try {
    return new URL(value).hostname.toLowerCase();
  } catch {
    return null;
  }
};

const trustedHosts = () =>
  new Set([hostOf(process.env.APP_URL), hostOf(process.env.WA_URL_SERVER)].filter(Boolean));

const ipv4ToInt = (ip) => ip.split('.').reduce((acc, part) => (acc << 8) + Number(part), 0) >>> 0;

const inRange = (value, base, bits) => {
  const mask = bits === 0 ? 0 : (~0 << (32 - bits)) >>> 0;
  return (value & mask) >>> 0 === (ipv4ToInt(base) & mask) >>> 0;
};

const ALWAYS_BLOCKED_V4 = [
  ['0.0.0.0', 8],
  ['169.254.0.0', 16],
  ['224.0.0.0', 4],
  ['240.0.0.0', 4],
];

const PRIVATE_V4 = [
  ['10.0.0.0', 8],
  ['100.64.0.0', 10],
  ['127.0.0.0', 8],
  ['172.16.0.0', 12],
  ['192.0.0.0', 24],
  ['192.168.0.0', 16],
  ['198.18.0.0', 15],
];

const mappedV4 = (ip) => {
  const match = /^::ffff:(\d+\.\d+\.\d+\.\d+)$/i.exec(ip);
  return match ? match[1] : null;
};

const classify = (address) => {
  const v4 = net.isIPv4(address) ? address : mappedV4(address);
  if (v4) {
    const value = ipv4ToInt(v4);
    if (ALWAYS_BLOCKED_V4.some(([base, bits]) => inRange(value, base, bits))) return 'blocked';
    if (PRIVATE_V4.some(([base, bits]) => inRange(value, base, bits))) return 'private';
    return 'public';
  }
  const lower = address.toLowerCase();
  if (lower === '::' || lower.startsWith('fe80') || lower.startsWith('ff') || lower.startsWith('fd00:ec2')) return 'blocked';
  if (lower === '::1' || lower.startsWith('fc') || lower.startsWith('fd')) return 'private';
  return 'public';
};

const policies = {
  media: { blockPrivate: () => process.env.NODE_ALLOW_PRIVATE_URLS !== 'true' },
  webhook: { blockPrivate: () => process.env.NODE_BLOCK_PRIVATE_WEBHOOKS === 'true' },
};

const isAllowed = (address, hostname, policy) => {
  const level = classify(address);
  if (level === 'blocked') return false;
  if (level === 'public') return true;
  if (trustedHosts().has(String(hostname).toLowerCase())) return true;
  return !policies[policy].blockPrivate();
};

const assertUrl = (raw, policy) => {
  let url;
  try {
    url = new URL(raw);
  } catch {
    throw new Error('Invalid URL');
  }
  if (url.protocol !== 'http:' && url.protocol !== 'https:') throw new Error('Unsupported URL protocol');
  const literal = url.hostname.replace(/^\[|\]$/g, '');
  if (net.isIP(literal) && !isAllowed(literal, literal, policy)) throw new Error('Target address is not allowed');
  return url;
};

const createLookup = (policy) => (hostname, options, callback) => {
  dns.lookup(hostname, { ...options, all: true }, (error, addresses) => {
    if (error) return callback(error);
    const list = Array.isArray(addresses) ? addresses : [{ address: addresses, family: net.isIPv6(addresses) ? 6 : 4 }];
    if (list.some((entry) => !isAllowed(entry.address, hostname, policy))) {
      return callback(new Error('Target address is not allowed'));
    }
    if (options?.all) return callback(null, list);
    return callback(null, list[0].address, list[0].family);
  });
};

const agentsFor = (policy) => {
  const lookup = createLookup(policy);
  return {
    httpAgent: new http.Agent({ lookup, keepAlive: true }),
    httpsAgent: new https.Agent({ lookup, keepAlive: true }),
  };
};

const guarded = {
  media: agentsFor('media'),
  webhook: agentsFor('webhook'),
};

const guardedRequestOptions = (policy) => ({ ...guarded[policy], maxRedirects: 3 });

export { assertUrl, guardedRequestOptions };
