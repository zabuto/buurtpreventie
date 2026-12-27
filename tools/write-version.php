<?php

declare(strict_types=1);

use App\Tools\Version\GitVersion;

// Without the autoloader: Composer runs this after every install, also one without the development packages.
require_once __DIR__ . '/Version/GitVersion.php';

// Usage: php tools/write-version.php [<checkout>]
// Writes the version of the checkout to VERSION in its root, where the app reads it. Outside Git the file stays as it is,
// without an error, so an install from a downloaded copy of the source succeeds.
$arguments = \is_array($_SERVER['argv'] ?? null) ? \array_slice($_SERVER['argv'], 1) : [];
$checkout = \is_string($arguments[0] ?? null) ? $arguments[0] : \dirname(__DIR__);

$version = new GitVersion($checkout)->current();
if (null === $version) {
    \fwrite(\STDERR, "No Git checkout with a commit, so VERSION stays as it is.\n");
    exit(0);
}

\file_put_contents($checkout . '/VERSION', $version . "\n");
\fwrite(\STDOUT, \sprintf("Version %s.\n", $version));
