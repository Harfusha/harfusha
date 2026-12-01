<?php
declare(strict_types=1);

// The development PHP server ignores Apache .htaccess rules. Serve only
// expected public static asset formats; route hidden/source files to CakePHP.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && !str_contains($path, '..')) {
        $segments = explode('/', ltrim($path, '/'));
        $hidden = false;
        foreach ($segments as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                $hidden = true;
                break;
            }
        }
        if (!$hidden && preg_match('#^/assets/(css|js)/([A-Za-z0-9_-]+)\.([a-f0-9]{12})\.(css|js)$#D', $path, $assetMatch) === 1
            && $assetMatch[1] === $assetMatch[4]
        ) {
            $assetPath = __DIR__ . '/assets/' . $assetMatch[1] . '/' . $assetMatch[2] . '.' . $assetMatch[4];
            if (is_file($assetPath) && str_starts_with(hash_file('sha256', $assetPath) ?: '', $assetMatch[3])) {
                header('Content-Type: ' . ($assetMatch[4] === 'css' ? 'text/css' : 'application/javascript') . '; charset=utf-8');
                header('Cache-Control: no-store');
                readfile($assetPath);
                exit;
            }
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $publicTypes = [
            'css', 'js', 'map', 'svg', 'png', 'jpg', 'jpeg', 'webp',
            'gif', 'ico', 'woff', 'woff2', 'ttf', 'txt', 'xml',
            'webmanifest', 'json', 'mp4', 'webm',
        ];
        if (!$hidden && in_array($extension, $publicTypes, true) && is_file(__DIR__ . $path)) {
            return false;
        }
    }
}
require dirname(__DIR__) . '/vendor/autoload.php';
$server = new \Cake\Http\Server(new \App\Application(dirname(__DIR__) . '/config'));
$server->emit($server->run());
