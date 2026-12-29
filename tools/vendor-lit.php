<?php

declare(strict_types=1);

use App\Tools\Lit\HttpFetcher;
use App\Tools\Lit\VendorFolder;
use App\Tools\Lit\VendorLitCommand;

require \dirname(__DIR__) . '/vendor/autoload.php';

$token = \getenv('GITHUB_TOKEN');
$command = new VendorLitCommand(
    new HttpFetcher(timeoutSeconds: 10.0, token: false === $token ? null : $token),
    new VendorFolder(\dirname(__DIR__) . '/frontend/vendor'),
    new DateTimeImmutable('now', new DateTimeZone('UTC')),
);
$arguments = \is_array($_SERVER['argv'] ?? null) ? \array_slice($_SERVER['argv'], 1) : [];
$result = $command->run(\array_values(\array_filter($arguments, \is_string(...))));

\fwrite(\STDOUT, $result->output);
\fwrite(\STDERR, $result->error);

exit($result->exitCode);
