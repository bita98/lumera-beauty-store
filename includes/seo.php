<?php

function storefrontRequestHost(): string
{
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));

    return preg_replace('/:\d+$/', '', $host) ?? '';
}

function storefrontRequestIsLocalHost(): bool
{
    $host = storefrontRequestHost();

    return $host === ''
        || $host === 'localhost'
        || $host === '127.0.0.1'
        || $host === '::1';
}

function storefrontPublicOrigin(): string
{
    static $origin = null;

    if ($origin !== null) {
        return $origin;
    }

    $configured = '';
    $configFile = dirname(__DIR__) . '/config/site.php';

    if (is_file($configFile)) {
        $config = require $configFile;
        $configured = rtrim((string) ($config['base_url'] ?? ''), '/');
    }

    if ($configured !== '' && !preg_match('/localhost|127\.0\.0\.1/i', $configured)) {
        $origin = $configured;

        return $origin;
    }

    if (storefrontRequestIsLocalHost()) {
        $origin = '';

        return $origin;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

    $origin = ($https ? 'https' : 'http') . '://' . (string) ($_SERVER['HTTP_HOST'] ?? '');

    return $origin;
}

function storefrontPublicPath(string $path): string
{
    $path = trim($path);

    if ($path === '') {
        return '/shop-project/';
    }

    if (preg_match('#^https?://#i', $path)) {
        $parsed = parse_url($path);

        return (string) ($parsed['path'] ?? '/shop-project/')
            . (isset($parsed['query']) && $parsed['query'] !== '' ? '?' . $parsed['query'] : '');
    }

    if ($path[0] !== '/') {
        $path = '/shop-project/' . ltrim($path, '/');
    }

    return $path;
}

function storefrontAbsoluteUrl(string $path): string
{
    if (preg_match('#^https?://#i', $path) && !preg_match('/localhost|127\.0\.0\.1/i', $path)) {
        return $path;
    }

    $path = storefrontPublicPath($path);
    $origin = storefrontPublicOrigin();

    return $origin === '' ? $path : $origin . $path;
}

function storefrontDefaultCanonicalPath(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/shop-project/index.php'));

    if (str_ends_with($script, '/index.php')) {
        return rtrim(substr($script, 0, -9), '/') . '/';
    }

    return $script;
}

function storefrontMetaDescriptionFromText(string $text, int $max = 160): string
{
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

    if ($text === '') {
        return '';
    }

    if (mb_strlen($text) <= $max) {
        return $text;
    }

    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');

    if ($space !== false && $space > 80) {
        $cut = mb_substr($cut, 0, $space);
    }

    return rtrim($cut, '،,;:. ') . '…';
}

function storefrontSendRobotsHeader(string $content = 'noindex, nofollow'): void
{
    if (!headers_sent()) {
        header('X-Robots-Tag: ' . $content, false);
    }
}

function storefrontCanonicalEqualsRequest(string $canonicalPath): bool
{
    $canonicalPath = storefrontPublicPath($canonicalPath);
    $requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
    $canonicalParts = parse_url($canonicalPath);
    $canonicalFile = (string) ($canonicalParts['path'] ?? '');

    if ($requestPath !== $canonicalFile) {
        return false;
    }

    parse_str((string) ($canonicalParts['query'] ?? ''), $expected);
    $actual = $_GET;

    unset($actual['added']);

    ksort($expected);
    ksort($actual);

    return $expected == $actual;
}

function storefrontRedirectToCanonical(string $canonicalPath, array $keepQuery = []): void
{
    if (storefrontCanonicalEqualsRequest($canonicalPath)) {
        return;
    }

    $target = storefrontPublicPath($canonicalPath);
    $extra = [];

    foreach ($keepQuery as $key) {
        if (isset($_GET[$key]) && $_GET[$key] !== '') {
            $extra[$key] = $_GET[$key];
        }
    }

    if ($extra !== []) {
        $target .= (str_contains($target, '?') ? '&' : '?') . http_build_query($extra);
    }

    header('Location: ' . $target, true, 301);
    exit;
}
