<?php
declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Throwable;

final class Html
{
    private const string RELEASE_ASSET_MAP_SCHEMA = 'public_asset_urls.v1';
    private const int RELEASE_ASSET_MAP_MAX_BYTES = 65536;

    /**
     * Request-scoped asset fingerprint cache to avoid repeated hash_file() I/O.
     *
     * @var array<string, string>
     */
    private static array $assetVersionCache = [];

    /** @var array<string, array<string, mixed>> */
    private static array $releaseAssetMapCache = [];

    /**
     * Only production packages contain this private, generated routing map.
     * Development always fingerprints the current source, even if a stale
     * generated map was left in a local directory.
     *
     * @return array<string, mixed>
     */
    private static function releaseAssetMap(string $root): array
    {
        if (Environment::get('APP_ENV') !== 'production') {
            return [];
        }
        if (isset(self::$releaseAssetMapCache[$root])) {
            return self::$releaseAssetMapCache[$root];
        }
        $mapPath = dirname(rtrim($root, "/\\")) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'asset-urls.generated.json';
        try {
            $raw = is_file($mapPath) && is_readable($mapPath)
                ? file_get_contents($mapPath, false, null, 0, self::RELEASE_ASSET_MAP_MAX_BYTES + 1)
                : false;
        } catch (Throwable) {
            return self::$releaseAssetMapCache[$root] = [];
        }
        if (!is_string($raw) || strlen($raw) > self::RELEASE_ASSET_MAP_MAX_BYTES) {
            return self::$releaseAssetMapCache[$root] = [];
        }
        try {
            $decoded = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::$releaseAssetMapCache[$root] = [];
        }
        if (!is_array($decoded) || ($decoded['schema'] ?? null) !== self::RELEASE_ASSET_MAP_SCHEMA
            || !is_array($decoded['assets'] ?? null)
        ) {
            return self::$releaseAssetMapCache[$root] = [];
        }

        $assets = [];
        foreach ($decoded['assets'] as $name => $entry) {
            if (is_string($name)) {
                $assets[$name] = $entry;
            }
        }

        return self::$releaseAssetMapCache[$root] = $assets;
    }

    /**
     * Encode untrusted text for safe inclusion in this output format.
     */
    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    /** Render inline code in curated plain text without accepting HTML. */
    public static function inlineCode(string $value): string
    {
        $parts = preg_split('/(`[^`\r\n]+`)/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return self::escape($value);
        }

        return implode('', array_map(static function (string $part): string {
            return str_starts_with($part, '`') && str_ends_with($part, '`') && strlen($part) > 2
                ? '<code>' . self::escape(substr($part, 1, -1)) . '</code>'
                : self::escape($part);
        }, $parts));
    }

    /** Add optional breaks at identifier boundaries while preserving the visible text. */
    public static function identifierText(string $value): string
    {
        $words = preg_split('/(\b[A-Za-z0-9_]{16,}\b)/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($words === false) {
            return self::escape($value);
        }

        return implode('', array_map(static function (string $word): string {
            if (!preg_match('/^[A-Za-z0-9_]{16,}$/', $word)) {
                return self::escape($word);
            }
            $parts = preg_split('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/u', $word);

            return $parts === false ? self::escape($word) : implode('<wbr>', array_map(self::escape(...), $parts));
        }, $words));
    }

    /** @param mixed $data */
    public static function json(mixed $data): string
    {
        return json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
                | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Put first-party asset digests in the path so shared caches cannot mix hosts.
     */
    public static function versionedAsset(string $asset): string
    {
        $allowed = [
            'assets/css/app.css',
            'assets/css/portfolio.css',
            'assets/css/journal.css',
            'assets/css/project-evidence.css',
            'assets/css/labs.css',
            'assets/js/app.js',
            'assets/js/lab-core.js',
            'assets/js/homelab.js',
            'assets/js/labs.js',
            'assets/js/admin.js',
            'assets/js/theme-init.js',
        ];
        if (!in_array($asset, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported public asset');
        }
        $root = defined('WWW_ROOT') ? WWW_ROOT : dirname(__DIR__, 2) . '/webroot/';
        $fullPath = $root . str_replace('/', DIRECTORY_SEPARATOR, $asset);
        $documentRootValue = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $documentRoot = is_string($documentRootValue) ? realpath($documentRootValue) : false;
        $publicRoot = realpath($root);
        $prefix = $documentRoot !== false && $publicRoot !== false && $documentRoot !== $publicRoot
            ? '/webroot/'
            : '/';
        $directory = pathinfo($asset, PATHINFO_DIRNAME);
        $filename = pathinfo($asset, PATHINFO_FILENAME);
        $extension = pathinfo($asset, PATHINFO_EXTENSION);
        $entry = self::releaseAssetMap($root)[$asset] ?? null;
        if (is_array($entry)
            && is_string($entry['digest'] ?? null) && preg_match('/^[a-f0-9]{12}$/D', $entry['digest']) === 1
            && is_int($entry['bytes'] ?? null) && $entry['bytes'] >= 0
        ) {
            // Build-owned immutable artifact: never take a path from the map.
            $versioned = $directory . '/' . $filename . '.' . $entry['digest'] . '.' . $extension;
            $fingerprintedPath = $root . str_replace('/', DIRECTORY_SEPARATOR, $versioned);
            if (is_file($fullPath) && filesize($fullPath) === $entry['bytes']
                && is_file($fingerprintedPath) && filesize($fingerprintedPath) === $entry['bytes']
            ) {
                return $prefix . $versioned;
            }
        }

        // Old packages, development and unavailable/incomplete map entries
        // retain the established current-source fingerprint behavior.
        $mtime = is_file($fullPath) ? filemtime($fullPath) : false;
        $size = is_file($fullPath) ? filesize($fullPath) : false;
        $cacheKey = $fullPath . '|' . $prefix . ($mtime !== false ? (string)$mtime : '0') . '|' . ($size !== false ? (string)$size : '0');
        if (isset(self::$assetVersionCache[$cacheKey])) {
            return self::$assetVersionCache[$cacheKey];
        }
        $digest = hash_file('sha256', $fullPath);
        if (!is_string($digest)) {
            throw new RuntimeException('Cannot fingerprint required public asset');
        }
        $versioned = $prefix . $directory . '/' . $filename . '.' . substr($digest, 0, 12) . '.' . $extension;
        self::$assetVersionCache[$cacheKey] = $versioned;

        return $versioned;
    }

    /**
     * Build a safe URL path for the selected locale.
     */
    public static function path(string $lang, string $route = '/'): string
    {
        $route = '/' . ltrim($route, '/');

        return '/' . ($lang === 'en' ? 'en' : 'cs') . ($route === '/' ? '/' : $route);
    }

    /**
     * Check an outbound or internal hyperlink against the allowed URL policy.
     */
    public static function safeUrl(string $url): string
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return '#';
        }

        if (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) {
            return $url;
        }

        if (str_contains($url, '\\')) {
            return '#';
        }

        $parsed = parse_url($url);
        if (
            !is_array($parsed) ||
            strtolower($parsed['scheme'] ?? '') !== 'https' ||
            isset($parsed['user']) ||
            isset($parsed['pass'])
        ) {
            return '#';
        }

        $host = strtolower($parsed['host'] ?? '');
        $allowedHosts = [
            'github.com',
            'www.github.com',
            'github.io',
            'adam-halfar.cz',
            'book.cakephp.org',
            'www.php.net',
            'phpstan.org',
        ];
        if (!in_array($host, $allowedHosts, true)) {
            return '#';
        }

        return $url;
    }
}
