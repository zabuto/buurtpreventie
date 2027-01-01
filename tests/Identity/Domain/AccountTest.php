<?php

declare(strict_types=1);

namespace App\Tests\Identity\Domain;

use App\Identity\Domain\Account;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class AccountTest extends TestCase
{
    #[Test]
    public function it_opens_without_a_password_or_login(): void
    {
        $account = Account::open(Uuid::v7());

        $this->assertSame([null, null], [$account->passwordHash(), $account->lastLoginAt()]);
    }

    #[Test]
    public function it_remembers_the_last_login(): void
    {
        $account = Account::open(Uuid::v7());

        $account->recordLogin(new DateTimeImmutable('2026-11-16T08:00:00+00:00'));

        $this->assertEquals(new DateTimeImmutable('2026-11-16T08:00:00+00:00'), $account->lastLoginAt());
    }

    #[Test]
    public function it_records_when_a_new_password_was_set(): void
    {
        $account = Account::open(Uuid::v7());

        $account->changePassword('$2y$04$new', new DateTimeImmutable('2026-11-16T09:00:00+00:00'));

        $this->assertEquals(
            ['$2y$04$new', new DateTimeImmutable('2026-11-16T09:00:00+00:00')],
            [$account->passwordHash(), $account->credentialsChangedAt()],
        );
    }

    /**
     * The column holds whole seconds, so a finer moment would differ from the one the next request reads.
     */
    #[Test]
    public function it_keeps_the_moment_of_a_new_password_in_whole_seconds(): void
    {
        $account = Account::open(Uuid::v7());

        $account->changePassword('$2y$04$new', new DateTimeImmutable('2026-11-16T09:00:00.654321+00:00'));

        $this->assertEquals(new DateTimeImmutable('2026-11-16T09:00:00+00:00'), $account->credentialsChangedAt());
    }

    /**
     * A renewed hash holds the same password, so devices that stay logged in keep working.
     */
    #[Test]
    public function it_keeps_the_moment_of_the_last_new_password_when_the_hash_is_renewed(): void
    {
        $account = Account::open(Uuid::v7());
        $account->changePassword('$2y$04$old', new DateTimeImmutable('2026-11-16T09:00:00+00:00'));

        $account->renewPasswordHash('$argon2id$renewed');

        $this->assertEquals(
            ['$argon2id$renewed', new DateTimeImmutable('2026-11-16T09:00:00+00:00')],
            [$account->passwordHash(), $account->credentialsChangedAt()],
        );
    }

    /**
     * @return iterable<string, array{callable(Account, DateTimeImmutable): void}>
     */
    public static function waysToEndEveryLogin(): iterable
    {
        yield 'a new password' => [static fn(Account $account, DateTimeImmutable $now) => $account->changePassword('$2y$04$next', $now)];
        yield 'the end of every remembered login' => [static fn(Account $account, DateTimeImmutable $now) => $account->endRememberedLogins($now)];
        yield 'the end of all access' => [static fn(Account $account, DateTimeImmutable $now) => $account->endAccess($now)];
    }

    /**
     * The version is the moment in whole seconds, so the same second twice would leave the logins of the first in place.
     *
     * @param callable(Account, DateTimeImmutable): void $end
     */
    #[DataProvider('waysToEndEveryLogin')]
    #[Test]
    public function it_gives_the_credentials_a_new_version_every_time_within_one_second_too(callable $end): void
    {
        $account = Account::open(Uuid::v7());
        $account->changePassword('$2y$04$new', new DateTimeImmutable('2026-11-16T09:00:00+00:00'));
        $account->changePassword('$2y$04$new', new DateTimeImmutable('2026-11-16T09:00:00.1+00:00'));
        $earlier = $account->credentialsVersion();

        $end($account, new DateTimeImmutable('2026-11-16T09:00:00.2+00:00'));

        $this->assertSame(['1794819601.000000', '1794819602.000000'], [$earlier, $account->credentialsVersion()]);
    }
}
