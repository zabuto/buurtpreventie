<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Persistence\Concurrency;

use App\Identity\UseCase\SetPassword\SetPassword;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundKernel;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * A login renews an outdated hash while the same member sets a new password, in the order RoundRaceTestCase explains.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentPasswordTest extends RoundRaceTestCase
{
    // @mago-expect lint:no-literal-password - a made-up password
    private const string NEW_PASSWORD = 'tafel wolk potlood';

    #[Test]
    public function a_login_that_renews_the_hash_leaves_a_password_set_at_the_same_moment_in_place(): void
    {
        $member = $this->walker();
        $this->storePasswordHash($member, \password_hash(RoundKernel::PASSWORD, \PASSWORD_BCRYPT, ['cost' => 5]));
        $this->connection->beginTransaction();
        $this->asWalker($member, fn() => ($this->handlers->newCredentials)(new SetPassword(self::NEW_PASSWORD)));

        $outcome = $this->whileHoldingTheLock('check-password', $member, $member);

        $hash = $this->connection->fetchOne('SELECT password_hash FROM account WHERE member_id = ?', [$member->toBinary()]);
        $this->assertIsString($hash);
        $this->assertSame(
            ['accepted', true, false],
            [$outcome, \password_verify(self::NEW_PASSWORD, $hash), \password_verify(RoundKernel::PASSWORD, $hash)],
        );
    }
}
