<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

#[Group('functional')]
final class InMemoryKernelTest extends KernelTestCase
{
    #[Override]
    protected static function getKernelClass(): string
    {
        return InMemoryKernel::class;
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function limiters(): iterable
    {
        yield 'login attempts pool' => ['limiter.login_per_ip', 30];
        yield 'token requests pool' => ['limiter.token_writes_per_hour', 20];
    }

    /**
     * Counts kept in the filesystem pool of the app would carry over to every later test and refuse its logins and
     * token writes with 429.
     */
    #[Test]
    #[DataProvider('limiters')]
    public function it_starts_every_kernel_with_unused_rate_limits(string $limiter, int $limit): void
    {
        self::limiter($limiter)->create('192.0.2.1')->consume($limit);
        self::ensureKernelShutdown();

        $accepted = self::limiter($limiter)->create('192.0.2.1')->consume()->isAccepted();

        $this->assertTrue($accepted);
    }

    private static function limiter(string $id): RateLimiterFactoryInterface
    {
        $factory = self::getContainer()->get($id);
        self::assertInstanceOf(RateLimiterFactoryInterface::class, $factory);

        return $factory;
    }
}
