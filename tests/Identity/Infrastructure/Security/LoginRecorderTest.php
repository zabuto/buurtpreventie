<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Security;

use App\Identity\Infrastructure\Security\LoginMethod;
use App\Identity\Infrastructure\Security\LoginRecorder;
use App\Shared\Domain\MemberProfile;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryInvitationRepository;
use App\Tests\Shared\Fake\FixedMemberDirectory;
use App\Tests\Shared\Fake\ImmediateDeferral;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class LoginRecorderTest extends TestCase
{
    private const string NOW = '2026-11-15T12:00:00+00:00';

    /**
     * An admin can erase the member while the login waits for its lock. An account made then would stay behind.
     */
    #[Test]
    public function it_leaves_no_trace_of_a_member_erased_during_the_login(): void
    {
        $memberId = Uuid::v7();
        $accounts = new InMemoryAccountRepository();
        $transaction = new ImmediateTransaction();
        $auditTrail = new RecordingAuditTrail($transaction);
        $recorder = new LoginRecorder(
            $accounts,
            new InMemoryInvitationRepository(),
            new FixedMemberDirectory([new MemberProfile($memberId, null, null, null, active: false)]),
            $auditTrail,
            $transaction,
            new ImmediateDeferral(),
            new MockClock(self::NOW),
        );

        $recorder->loggedIn($memberId, '192.0.2.17', LoginMethod::Password);

        $this->assertNull($accounts->ofMember($memberId));
        $this->assertSame([], $auditTrail->recorded);
    }
}
