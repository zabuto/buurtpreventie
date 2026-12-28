<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\ChangeLanguage;

use App\Membership\Domain\Member;
use App\Membership\UseCase\ChangeLanguage\ChangeLanguage;
use App\Membership\UseCase\ChangeLanguage\ChangeLanguageHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Language;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Shared\Fake\FakeAuthorization;
use App\Tests\Shared\Fake\ImmediateTransaction;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ChangeLanguageHandlerTest extends TestCase
{
    private InMemoryMemberRepository $members;
    private RecordingAuditTrail $auditTrail;
    private ImmediateTransaction $transaction;
    private Member $sam;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->transaction = new ImmediateTransaction();
        $this->auditTrail = new RecordingAuditTrail($this->transaction);
        $this->sam = MemberFixture::stored($this->members, 'sam@example.org', 'Sam Carter', 'Sam C.');
    }

    #[Test]
    public function it_records_the_first_language_and_each_change_with_the_one_before(): void
    {
        $this->handler()(new ChangeLanguage($this->sam->id()->toRfc4122(), 'en'));
        $this->handler()(new ChangeLanguage($this->sam->id()->toRfc4122(), 'nl'));

        $this->assertSame(Language::Dutch, $this->sam->language());
        $this->assertEquals(
            [
                new AuditedAction('member.language_changed', 'member', $this->sam->id(), ['language' => ['old' => null, 'new' => 'en']]),
                new AuditedAction('member.language_changed', 'member', $this->sam->id(), ['language' => ['old' => 'en', 'new' => 'nl']]),
            ],
            $this->auditTrail->recorded,
        );
    }

    #[Test]
    public function it_asks_whether_the_actor_may_change_the_language_of_this_member(): void
    {
        $authorization = FakeAuthorization::refusing();

        $refusal = null;
        try {
            $this->handler($authorization)(new ChangeLanguage($this->sam->id()->toRfc4122(), 'en'));
        } catch (AccessDenied $exception) {
            $refusal = $exception;
        }

        $this->assertInstanceOf(AccessDenied::class, $refusal);
        $this->assertSame([['member.change_language', $this->sam]], $authorization->asked);
        $this->assertSame([null, []], [$this->sam->language(), $this->auditTrail->recorded]);
    }

    private function handler(?FakeAuthorization $authorization = null): ChangeLanguageHandler
    {
        return new ChangeLanguageHandler(
            $this->members,
            $authorization ?? FakeAuthorization::granting(),
            $this->auditTrail,
            $this->transaction,
        );
    }
}
