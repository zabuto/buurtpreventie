<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Notification;

use App\Membership\Domain\Member;
use App\Settings\Domain\Setting;
use App\Shared\Domain\Language;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Notification\MailNotifier;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;

/**
 * The language of a mail about an account: that of the member it goes to, or else that of the association.
 * RoundMailsTest covers the mails about a round.
 */
#[Group('functional')]
final class MailLanguageTest extends ApiTestCase
{
    /**
     * @return iterable<string, array{string, array<string, string|int>, string, string}> type, parameters, subject and
     *     a line of both bodies
     */
    public static function accountMailsInEnglish(): iterable
    {
        yield 'login code' => ['account.login_code', ['code' => '4829 1375', 'minutes' => 60], 'Your login code', 'Your login code is:'];
        yield 'invitation' => [
            'account.invitation',
            // @mago-expect lint:no-literal-password - a made-up secret for the link
            ['secret' => 'made-up', 'hours' => 48],
            'You are invited to the app of Buurtpreventie',
            'Open the link to log in.',
        ];
        yield 'new token' => [
            'account.token_created',
            ['tokenName' => 'Script', 'scopes' => 'read', 'expiresAt' => '2027-02-13T12:00:00+00:00'],
            'New token in your name',
            'It works until Saturday 13 February 2027.',
        ];
        yield 'daily limit' => [
            'account.token_limit_reached',
            ['tokenName' => 'Script', 'reachedAt' => '2026-11-16T22:30:00+00:00'],
            'Your token "Script" went over the limit for one day',
            'On Monday 16 November at 23:30',
        ];
    }

    /**
     * @param array<string, string|int> $parameters
     */
    #[Test]
    #[DataProvider('accountMailsInEnglish')]
    public function it_mails_a_member_in_their_own_language_whatever_that_of_the_association(
        string $type,
        array $parameters,
        string $subject,
        string $line,
    ): void {
        self::bootKernel();
        self::associationLanguage('nl');
        $member = self::member();
        $member->changeLanguage(Language::English);

        self::service(MailNotifier::class)->send(new Notification($member->id(), $type, $parameters));

        $mail = self::sentMail();
        $this->assertSame([$subject, true, true, true], [
            $mail->getSubject(),
            \str_contains((string) $mail->getTextBody(), $line),
            \str_contains((string) $mail->getHtmlBody(), $line),
            \str_contains((string) $mail->getHtmlBody(), '<html lang="en">'),
        ]);
    }

    #[Test]
    public function it_mails_a_member_without_a_language_in_that_of_the_association(): void
    {
        self::bootKernel();
        self::associationLanguage('en');

        self::service(MailNotifier::class)->send(new Notification(self::member()->id(), 'account.login_code', ['code' => '4829 1375', 'minutes' => 60]));

        $this->assertSame('Your login code', self::sentMail()->getSubject());
    }

    private static function associationLanguage(string $language): void
    {
        self::service(InMemorySettingRepository::class)->add(Setting::of('app.language', $language));
    }

    private static function member(): Member
    {
        return MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'sam@example.org', 'Sam Carter', 'Sam C.');
    }

    private static function sentMail(): Email
    {
        self::assertEmailCount(1);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $mail);

        return $mail;
    }
}
