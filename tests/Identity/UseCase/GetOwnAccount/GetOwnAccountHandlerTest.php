<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\GetOwnAccount;

use App\Identity\Domain\Account;
use App\Identity\UseCase\GetOwnAccount\GetOwnAccount;
use App\Identity\UseCase\GetOwnAccount\GetOwnAccountHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Shared\Fake\FixedExecutionContext;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class GetOwnAccountHandlerTest extends TestCase
{
    private InMemoryAccountRepository $accounts;
    private Uuid $memberId;

    #[Override]
    protected function setUp(): void
    {
        $this->accounts = new InMemoryAccountRepository();
        $this->memberId = Uuid::v7();
        $this->login(Uuid::v7(), '2026-11-12T12:00:00+00:00');
    }

    #[Test]
    public function it_tells_the_member_acting_their_own_last_login_in_local_time(): void
    {
        $this->login($this->memberId, '2026-11-10T08:30:00+00:00');

        $output = $this->handler()(new GetOwnAccount());

        $this->assertSame('2026-11-10T09:30:00+01:00', $output->lastLoginAt);
    }

    #[Test]
    public function it_tells_a_member_without_an_account_no_last_login(): void
    {
        $output = $this->handler()(new GetOwnAccount());

        $this->assertNull($output->lastLoginAt);
    }

    #[Test]
    public function it_refuses_when_nobody_acts(): void
    {
        $this->expectException(AccessDenied::class);

        new GetOwnAccountHandler($this->accounts, new FixedExecutionContext())(new GetOwnAccount());
    }

    private function login(Uuid $memberId, string $at): void
    {
        $account = Account::open($memberId);
        $account->recordLogin(new DateTimeImmutable($at));
        $this->accounts->add($account);
    }

    private function handler(): GetOwnAccountHandler
    {
        return new GetOwnAccountHandler($this->accounts, new FixedExecutionContext(new Actor($this->memberId, [])));
    }
}
