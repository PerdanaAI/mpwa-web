<?php
/*
Copyright © Magd Almuntaser, OneXGen Technology. All rights reserved.
Project: MPWA Whatsapp Gateway | Multi Device
Licensed under the CC BY-NC-ND 4.0 License.
For details, visit https://creativecommons.org/licenses/by-nc-nd/4.0/.
*/

use Illuminate\Support\Facades\Http;

function str_extract($str, $pattern, $get = null, $default = null)
{
    $result = [];
    preg_match($pattern, $str, $matches);
    preg_match_all('/(\(\?P\<(?P<name>.+)\>\.\+\)+)/U', $pattern, $captures);
    $names = $captures['name'] ?? [];
    foreach ($names as $name) {
        $result[$name] = $matches[$name] ?? null;
    }
    return $get ? $result[$get] ?? $default : $result;
}

function wrap_str($str = '', $first_delimiter = "'", $last_delimiter = null)
{
    if (!$last_delimiter) {
        return $first_delimiter . $str . $first_delimiter;
    }

    return $first_delimiter . $str . $last_delimiter;
}

function getExtensionImageFromUrl($url)
{
    $url = explode('.', $url);
    $extension = end($url);
    return $extension;
}

function node_secret(): string
{
    return hash_hmac('sha256', 'mpwa-node-internal', (string) config('app.key'));
}

function node_http(int $timeout = 30): \Illuminate\Http\Client\PendingRequest
{
    return Http::withOptions(['verify' => false])
        ->withHeaders(['X-MPWA-Key' => node_secret()])
        ->timeout($timeout)
        ->asForm();
}

function node_url(string $path = ''): string
{
    return rtrim((string) env('WA_URL_SERVER'), '/') . $path;
}

function is_node_request(\Psr\Http\Message\UriInterface $uri): bool
{
    $target = parse_url(node_url());
    if (!$target || empty($target['host'])) {
        return false;
    }

    $scheme = $target['scheme'] ?? 'http';
    $port = (int) ($target['port'] ?? ($scheme === 'https' ? 443 : 80));
    $nodePort = (int) env('PORT_NODE');
    $requestPort = $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80);
    $hosts = array_unique([strtolower($target['host']), 'localhost', '127.0.0.1']);

    return in_array(strtolower($uri->getHost()), $hosts, true) && in_array($requestPort, array_filter([$port, $nodePort]), true);
}

function node_socket_token(): string
{
    $user = auth()->user();
    if (!$user) {
        return '';
    }

    $payload = rtrim(strtr(base64_encode(json_encode([
        'uid' => $user->id,
        'adm' => $user->level === 'admin' ? 1 : 0,
        'exp' => time() + 43200,
    ])), '+/', '-_'), '=');

    $key = hash_hmac('sha256', 'mpwa-socket', (string) config('app.key'));

    return $payload . '.' . hash_hmac('sha256', $payload, $key);
}

function clearCacheNode($request = false)
{
    try {
        node_http(5)->post(node_url('/backend-clearCache'), ['body' => $request]);
        return true;
    } catch (\Throwable $th) {
        return false;
    }
}

function setEnv(string $key, string $value)
{
    if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
        return;
    }

    $value = str_replace(["\r", "\n"], '', $value);
    if (preg_match('/[\s#"\'\\\\]/', $value) && !preg_match('/^".*"$/', $value)) {
        $value = '"' . addcslashes($value, '"\\') . '"';
    }

    $path = base_path('.env');
    $lines = file_exists($path) ? preg_split('/\r\n|\n|\r/', (string) file_get_contents($path)) : [];
    $found = false;

    foreach ($lines as $index => $line) {
        if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/', $line)) {
            $lines[$index] = $key . '=' . $value;
            $found = true;
            break;
        }
    }

    if (!$found) {
        $lines[] = $key . '=' . $value;
    }

    file_put_contents($path, implode(PHP_EOL, array_filter($lines, fn ($line, $i) => $line !== '' || $i < count($lines) - 1, ARRAY_FILTER_USE_BOTH)) . PHP_EOL, LOCK_EX);
}

function backWithFlash($type, $message)
{
    return redirect()->back()->with('alert', ['type' => $type, 'msg' => $message]);
}

function redirectWithFlash($type, $message, $url)
{
    return redirect($url)->with('alert', ['type' => $type, 'msg' => $message]);
}

function asset_index($path, $secure = null)
{
	$index = env('THEME_INDEX') ?? 'lezir';
    return url('index/' . $index . '/' . ltrim($path, '/'));
}

function __index($key, $replace = [], $locale = null)
{
    $langPath = resource_path('lang/index');

    $locale = $locale ?? app()->getLocale();

    $translator = new \Illuminate\Translation\FileLoader(new \Illuminate\Filesystem\Filesystem, $langPath);
    $translator = new \Illuminate\Translation\Translator($translator, $locale);

    return $translator->get($key, $replace);
}

function safe_html(?string $html): string
{
    $html = (string) $html;
    if (trim($html) === '') {
        return '';
    }

    $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'a', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr'];
    $droppedTags = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'template', 'noscript', 'link', 'meta', 'base'];

    $previous = libxml_use_internal_errors(true);
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $document->getElementsByTagName('div')->item(0);
    if (!$root) {
        return e($html);
    }

    $clean = function (DOMNode $node) use (&$clean, $allowedTags, $droppedTags): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!$child instanceof DOMElement) {
                if ($child instanceof DOMComment) {
                    $node->removeChild($child);
                }
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, $droppedTags, true)) {
                $node->removeChild($child);
                continue;
            }

            $clean($child);

            if (!in_array($tag, $allowedTags, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $href = $tag === 'a' ? trim((string) $child->getAttribute('href')) : '';
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $child->removeAttributeNode($attribute);
            }

            if ($tag === 'a' && preg_match('#^(https?://|mailto:|tel:)#i', $href)) {
                $child->setAttribute('href', $href);
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer nofollow');
            }
        }
    };

    $clean($root);

    $output = '';
    foreach ($root->childNodes as $child) {
        $output .= $document->saveHTML($child);
    }

    return $output;
}

function is_safe_remote_url(string $url, array $allowedHosts = []): bool
{
    $parts = parse_url($url);
    if (!$parts || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
        return false;
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }

    $host = strtolower(trim($parts['host'], '[]'));

    if ($allowedHosts !== []) {
        $matches = false;
        foreach ($allowedHosts as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.' . $allowed)) {
                $matches = true;
                break;
            }
        }
        if (!$matches) {
            return false;
        }
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $addresses = [$host];
    } else {
        $addresses = gethostbynamel($host) ?: [];
        $records = @dns_get_record($host, DNS_AAAA) ?: [];
        foreach ($records as $record) {
            $addresses[] = $record['ipv6'] ?? '';
        }
    }

    $addresses = array_filter($addresses);
    if ($addresses === []) {
        return false;
    }

    foreach ($addresses as $address) {
        if (!filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }

    return true;
}

function fetch_remote_image(string $url, int $maxBytes = 5242880): ?array
{
    if (!is_safe_remote_url($url)) {
        return null;
    }

    try {
        $response = Http::timeout(15)->withOptions(['allow_redirects' => false, 'stream' => false])->get($url);
    } catch (\Throwable $e) {
        return null;
    }

    if (!$response->successful() || strlen($response->body()) > $maxBytes) {
        return null;
    }

    $info = @getimagesizefromstring($response->body());
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($extensions[$info[2]])) {
        return null;
    }

    return ['body' => $response->body(), 'extension' => $extensions[$info[2]]];
}
