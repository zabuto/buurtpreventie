<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Notification;

use App\Membership\Domain\Member;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Notification\MailNotifier;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Support\ApiTestCase;
use App\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * What the log tells of a mail, and what it leaves out.
 */
#[Group('functional')]
final class MailLogTest extends ApiTestCase
{
    /**
     * Without a queue this line is the only trace that a mail left the app; the log is no place for who it went to.
     */
    #[Test]
    public function it_logs_that_the_mail_server_accepted_the_mail_without_the_address_or_the_text(): void
    {
        self::bootKernel();
        $member = self::member()->id();

        self::service(MailNotifier::class)->send(new Notification($member, 'account.login_code', ['code' => '4829 1375', 'minutes' => 60]));

        $this->assertSame(
            [[
                'level' => 'notice',
                'message' => 'Mail {type} for member {recipient} accepted by the mail server',
                'context' => ['type' => 'account.login_code', 'recipient' => $member->toRfc4122()],
            ]],
            \array_values(\array_filter(
                self::service(RecordingLogger::class)->records,
                static fn(array $record): bool => 'debug' !== $record['level'],
            )),
        );
    }

    #[Test]
    public function it_mails_nothing_to_a_deactivated_member_and_logs_that_without_the_parameters(): void
    {
        self::bootKernel();
        $member = self::member();
        $member->deactivate();

        self::service(MailNotifier::class)->send(new Notification($member->id(), 'account.login_code', ['code' => '4829 1375', 'minutes' => 60]));

        self::assertEmailCount(0);
        $this->assertStringNotContainsString('4829 1375', \json_encode(self::service(RecordingLogger::class)->records, \JSON_THROW_ON_ERROR));
        $this->assertContains('No address for notification {type} for member {recipient}', \array_column(
            self::service(RecordingLogger::class)->records,
            'message',
        ));
    }

    private static function member(): Member
    {
        return MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'jan@example.org', 'Jan Bakker', 'Jan B.');
    }
}
