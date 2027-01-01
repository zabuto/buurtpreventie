<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security\Concurrency;

use App\Tests\Support\ApiTestCase;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Lock\LockFactory;

/**
 * Requests at the same moment each count: a limit reads and writes its count under a lock. The test holds the lock of
 * every limit, so a second process that counts without one gets ahead of it.
 */
#[Group('functional')]
final class RateLimitLockTest extends ApiTestCase
{
    private const array LIMITS = [
        'login_per_address',
        'login_per_ip',
        'login_code_per_address',
        'login_code_per_address_total',
        'login_code_per_ip',
        'login_code_per_member',
        'token_reads_per_minute',
        'token_reads_per_day',
        'token_writes_per_hour',
        'withdrawal_mails',
    ];
    private const int HEAD_START_IN_MICROSECONDS = 100_000;
    private const int TIMEOUT_IN_SECONDS = 20;

    private string $key;

    #[Override]
    protected function setUp(): void
    {
        $this->key = \bin2hex(\random_bytes(6));
    }

    #[Override]
    protected function tearDown(): void
    {
        \array_map(\unlink(...), self::lockFiles('*-' . $this->key . '.*'));

        parent::tearDown();
    }

    #[Test]
    public function it_counts_no_request_while_another_process_counts_one(): void
    {
        $factory = self::service(LockFactory::class);
        $locks = [];
        foreach (self::LIMITS as $limit) {
            $locks[$limit] = $factory->createLock($limit . '-' . $this->key);
            $locks[$limit]->acquire();
        }

        $process = \proc_open([\PHP_BINARY, __DIR__ . '/consume-limits.php', $this->key, ...self::LIMITS], [1 => ['pipe', 'w']], $pipes, null, [
            ...\getenv(),
            'APP_ENV' => 'test',
        ]);
        $this->assertIsResource($process);
        $output = $pipes[1] ?? null;
        $this->assertIsResource($output);
        $this->assertSame('ready', self::nextLine($output));

        $aheadOfTheLock = [];
        $counted = [];
        foreach ($locks as $limit => $lock) {
            if (self::hasOutput($output, 0, self::HEAD_START_IN_MICROSECONDS)) {
                $aheadOfTheLock[] = $limit;
            }
            $lock->release();
            $counted[] = self::nextLine($output);
        }
        \proc_close($process);

        $this->assertSame([[], self::LIMITS], [$aheadOfTheLock, $counted]);
    }

    /**
     * A lock file stays behind with the start of its key in its name.
     */
    #[Test]
    public function it_leaves_no_ip_address_in_the_name_of_a_lock_file(): void
    {
        \array_map(\unlink(...), self::lockFiles('*login_code_per_ip*'));
        $client = self::createClient(server: ['REMOTE_ADDR' => '203.0.113.7']);

        $client->jsonRequest('POST', '/api/v1/auth/login-code', ['email' => 'jan@example.org']);

        self::assertNotSame([], self::lockFiles('*login_code_per_ip*'));
        self::assertSame([], self::lockFiles('*203.0.113*'));
    }

    /**
     * @return list<string>
     */
    private static function lockFiles(string $pattern): array
    {
        $files = \glob(\dirname(__DIR__, 5) . '/var/lock/test/' . $pattern);

        return false === $files ? [] : $files;
    }

    /**
     * @param resource $output
     *
     * @phpstan-impure
     */
    private static function nextLine($output): string
    {
        self::assertTrue(self::hasOutput($output, self::TIMEOUT_IN_SECONDS, 0), 'The second process printed nothing.');

        return \trim((string) \fgets($output));
    }

    /**
     * @param resource $output
     */
    private static function hasOutput($output, int $seconds, int $microseconds): bool
    {
        $read = [$output];
        $none = null;

        return 1 === \stream_select($read, $none, $none, $seconds, $microseconds);
    }
}
