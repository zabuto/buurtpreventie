<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Mail;

use App\Patrol\Infrastructure\Mail\RateLimitedWithdrawalMails;
use App\Tests\Support\ApiTestCase;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

#[Group('functional')]
final class RateLimitedWithdrawalMailsTest extends ApiTestCase
{
    private RateLimitedWithdrawalMails $mails;
    private Uuid $round;
    private Uuid $walker;

    #[Override]
    protected function setUp(): void
    {
        self::bootKernel();
        $this->mails = self::service(RateLimitedWithdrawalMails::class);
        $this->round = Uuid::v7();
        $this->walker = Uuid::v7();
    }

    #[Test]
    public function it_gives_a_walker_two_turns_for_a_round(): void
    {
        $turns = \array_map(fn(): bool => $this->mails->claim($this->round, $this->walker), [1, 2, 3]);

        $this->assertSame([true, true, false], $turns);
    }

    #[Test]
    public function it_counts_another_walker_and_another_round_apart(): void
    {
        $this->mails->claim($this->round, $this->walker);
        $this->mails->claim($this->round, $this->walker);

        $turns = [$this->mails->claim($this->round, Uuid::v7()), $this->mails->claim(Uuid::v7(), $this->walker)];

        $this->assertSame([true, true], $turns);
    }
}
