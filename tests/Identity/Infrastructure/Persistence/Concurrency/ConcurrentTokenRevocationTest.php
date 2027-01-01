<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Persistence\Concurrency;

use App\Identity\UseCase\RevokeApiToken\RevokeApiToken;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundRaceTestCase;
use DAMA\DoctrineTestBundle\PHPUnit\SkipDatabaseRollback;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * One API token revoked twice at the same moment, in the order RoundRaceTestCase explains. Both requests would find it
 * in use without the lock on its row, and each would record the revocation.
 */
#[Group('database')]
#[SkipDatabaseRollback]
final class ConcurrentTokenRevocationTest extends RoundRaceTestCase
{
    #[Test]
    #[TestWith(['revoke-token'])]
    #[TestWith(['revoke-tokens'])]
    public function a_token_revoked_twice_at_once_is_recorded_once(string $second): void
    {
        $member = $this->walker();
        $token = $this->storeToken($member);

        $this->connection->beginTransaction();
        $this->asWalker($member, fn() => ($this->handlers->endApiAccess)(new RevokeApiToken($token->toRfc4122())));
        $outcome = $this->whileHoldingTheLock($second, 'revoke-token' === $second ? $token : $member, $member);

        $this->assertSame(
            ['done', 1],
            [$outcome, $this->numberOf("SELECT COUNT(*) FROM audit_entry WHERE action = 'api_token.revoked' AND subject_id = ?", $token)],
        );
    }
}
