<?php

declare(strict_types=1);

/*
 * The router of PHP's built-in server for the browser tests. It serves frontend/ on /app/ with the headers that Apache
 * takes from frontend/.htaccess, and gives every other request to the app.
 */

use App\Tests\Support\FrontendFiles;
use App\Tests\Support\FrontendHeaders;

$projectRoot = \dirname(__DIR__, 2);
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = \rawurldecode((string) \parse_url(\is_string($uri) ? $uri : '/', \PHP_URL_PATH));

if (!\str_starts_with($path, '/app/')) {
    if (\is_file($projectRoot . '/public' . $path)) {
        return false;
    }

    // The Symfony runtime includes the file named here, and does nothing when the autoloader is loaded before it.
    $_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/public/index.php';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    require $projectRoot . '/public/index.php';

    return true;
}

require_once $projectRoot . '/vendor/autoload.php';

$folder = (string) \realpath(FrontendFiles::ROOT);
$file = \realpath($folder . '/' . ('/app/' === $path ? 'index.html' : \substr($path, \strlen('/app/'))));
if (false === $file || !\is_file($file) || !\str_starts_with($file, $folder . '/') || \str_starts_with(\basename($file), '.')) {
    \http_response_code(404);

    return true;
}

foreach (FrontendHeaders::all() as $name => $value) {
    \header($name . ': ' . $value);
}
\header('Content-Type: ' . match (\pathinfo($file, \PATHINFO_EXTENSION)) {
    'html' => 'text/html; charset=utf-8',
    'css' => 'text/css; charset=utf-8',
    'js' => 'text/javascript; charset=utf-8',
    'json' => 'application/json',
    'svg' => 'image/svg+xml',
    default => 'application/octet-stream',
});
\readfile($file);

return true;
