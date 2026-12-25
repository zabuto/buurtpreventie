<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security\Concurrency;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * The test kernel and its rate limits, for the process that runs outside PHPUnit. Abstract, so PHPUnit looks for no
 * tests in it.
 */
abstract class LimiterKernel extends ApiTestCase
{
    public static function limiter(string $name): RateLimiterFactoryInterface
    {
        $factory = self::getContainer()->get('limiter.' . $name);
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $factory);

        return $factory;
    }
}
