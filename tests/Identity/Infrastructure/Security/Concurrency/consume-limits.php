<?php

declare(strict_types=1);

/**
 * Takes one request from each given rate limit in a process of its own, and prints "ready" and then the name of each
 * limit once it was counted. Usage: php consume-limits.php <key> <limit>...
 */

use App\Tests\Identity\Infrastructure\Security\Concurrency\LimiterKernel;

require __DIR__ . '/../../../../bootstrap.php';

/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];
$key = $arguments[1] ?? '';
$limits = [];
foreach (\array_slice($arguments, 2) as $name) {
    $limits[$name] = LimiterKernel::limiter($name)->create($key);
}

echo "ready\n";
foreach ($limits as $name => $limit) {
    $limit->consume();
    echo $name . "\n";
}
