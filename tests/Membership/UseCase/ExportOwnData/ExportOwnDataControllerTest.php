<?php

declare(strict_types=1);

namespace App\Tests\Membership\UseCase\ExportOwnData;

use App\Audit\Domain\AuditEntry;
use App\Identity\Domain\Account;
use App\Identity\Domain\ApiToken;
use App\Identity\Domain\TokenScope;
use App\Identity\Domain\TokenTerms;
use App\Membership\Domain\Member;
use App\Membership\UseCase\ExportOwnData\ExportOwnData;
use App\Membership\UseCase\ExportOwnData\ExportOwnDataHandler;
use App\Membership\UseCase\ExportOwnData\ExportOwnDataOutput;
use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundComment;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Shared\Domain\Actor;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Channel;
use App\Shared\Domain\PhoneNumber;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Identity\Fake\InMemoryAccountRepository;
use App\Tests\Identity\Fake\InMemoryApiTokenRepository;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Patrol\Fake\InMemoryRoundCommentRepository;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Support\ApiTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

#[Group('functional')]
final class ExportOwnDataControllerTest extends ApiTestCase
{
    // @mago-expect lint:no-literal-password - a made-up secret of a token the export must not show
    private const string SECRET = 'bpt_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    #[Test]
    public function it_hands_the_member_their_profile_rounds_reports_comments_tokens_and_activity_as_a_file(): void
    {
        $client = self::createClient();
        $jan = self::actingAs($client);
        self::sharedRound($jan, self::piet());

        $client->request('GET', '/api/v1/me/export');

        self::assertResponseIsSuccessful();
        /** @var array{profile: array{email: string}, patrol: array{rounds: list<mixed>, reports: list<array{note: string|null}>, comments: list<mixed>}, tokens: array{tokens: list<array{name: string}>}, activity: list<array{action: string}>} $export */
        $export = self::json($client);
        $this->assertSame(
            ['ingelogd@example.org', 1, ['Lantaarn kapot.'], 1, ['Script'], ['member.changed']],
            [
                $export['profile']['email'],
                \count($export['patrol']['rounds']),
                \array_column($export['patrol']['reports'], 'note'),
                \count($export['patrol']['comments']),
                \array_column($export['tokens']['tokens'], 'name'),
                \array_column($export['activity'], 'action'),
            ],
        );
    }

    /**
     * Two files on one phone show which is the newest, on the clock the member lives by.
     */
    #[Test]
    public function it_names_the_file_after_the_moment_of_the_export_in_the_netherlands(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client);
        self::service(MockClock::class)->modify('2026-12-25T23:47:59+00:00');

        $client->request('GET', '/api/v1/me/export');

        self::assertResponseHeaderSame('Content-Disposition', 'attachment; filename=buurtpreventie-gegevens-2026-12-26-0047.json');
        $this->assertSame('2026-12-26T00:47:59+01:00', self::json($client)['exportedAt'] ?? null);
    }

    #[Test]
    public function it_tells_the_member_their_last_login_and_whether_mcp_is_open_to_them(): void
    {
        $client = self::createClient();
        $jan = self::actingAs($client);
        $jan->allowMcp(true);
        $account = Account::open($jan->id());
        $account->recordLogin(new DateTimeImmutable('2026-11-10T08:30:00+00:00'));
        self::service(InMemoryAccountRepository::class)->add($account);

        $client->request('GET', '/api/v1/me/export');

        /** @var array{profile: array{mcpAllowed: bool}, account: array{lastLoginAt: string|null}} $export */
        $export = self::json($client);
        $this->assertSame([true, '2026-11-10T09:30:00+01:00'], [$export['profile']['mcpAllowed'], $export['account']['lastLoginAt']]);
    }

    /**
     * A field that joins the profile belongs in the export too (GDPR article 15). Whether a login is recent says
     * something about the session, not about the member.
     */
    #[Test]
    public function it_holds_every_field_of_the_profile_but_the_state_of_the_session(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        self::actingAs($client);
        $client->request('GET', '/api/v1/me');
        $profile = self::json($client);
        $this->assertArrayHasKey('recentlyAuthenticated', $profile);
        unset($profile['recentlyAuthenticated']);

        $client->request('GET', '/api/v1/me/export');

        $this->assertSame($profile, self::json($client)['profile'] ?? null);
    }

    #[Test]
    public function it_holds_nothing_of_another_member_but_the_display_name(): void
    {
        $client = self::createClient();
        $jan = self::actingAs($client);
        $piet = self::piet();
        self::sharedRound($jan, $piet);

        $client->request('GET', '/api/v1/me/export');

        $body = (string) $client->getResponse()->getContent();
        $this->assertStringContainsString('Piet V.', $body);
        foreach (['piet@example.org', 'Piet de Vries', '020 999 8888', 'Kerkstraat 9', $piet->id()->toRfc4122(), 'Tot de volgende keer.'] as $ofPiet) {
            $this->assertStringNotContainsString($ofPiet, $body);
        }
    }

    #[Test]
    public function it_never_holds_the_secret_of_a_token(): void
    {
        $client = self::createClient();
        $jan = self::actingAs($client);
        self::sharedRound($jan, self::piet());

        $client->request('GET', '/api/v1/me/export');

        $this->assertStringNotContainsString(\substr(self::SECRET, 4), (string) $client->getResponse()->getContent());
    }

    /**
     * Tokens are managed in the browser only, so whoever holds one gets no list of the others and no activity about
     * them. Null instead of an empty list, which would say that the member has none.
     */
    #[Test]
    public function it_leaves_out_everything_about_tokens_for_a_request_with_an_api_token(): void
    {
        $client = self::createClient();
        $jan = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'jan@example.org', 'Jan Bakker', 'Jan B.');
        self::sharedRound($jan, self::piet());
        self::service(RecordingAuditEntryRepository::class)->add(AuditEntry::of(
            new AuditedAction('api_token.created', 'api_token', Uuid::v7(), ['name' => ['old' => null, 'new' => 'Script']]),
            $jan->id(),
            'Jan B.',
            Channel::Web,
            new DateTimeImmutable('2026-11-01T10:00:00+00:00'),
        ));

        $client->request('GET', '/api/v1/me/export', server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::SECRET]);

        self::assertResponseIsSuccessful();
        /** @var array{profile: array{email: string}, patrol: array{rounds: list<mixed>}, tokens: mixed, activity: list<array{action: string}>} $export */
        $export = self::json($client);
        $this->assertSame(
            ['jan@example.org', 1, null, ['member.changed']],
            [
                $export['profile']['email'],
                \count($export['patrol']['rounds']),
                $export['tokens'],
                \array_column($export['activity'], 'action'),
            ],
        );
    }

    /**
     * @return iterable<string, array{int, int, bool}>
     */
    public static function lengthsOfAnActivity(): iterable
    {
        yield 'as many as the file holds' => [10_000, 10_000, true];
        yield 'one more' => [10_001, 10_000, false];
    }

    /**
     * Without an end to the list a member with a very long activity would take the memory of the server.
     */
    #[DataProvider('lengthsOfAnActivity')]
    #[Test]
    public function it_holds_the_newest_ten_thousand_actions_and_says_whether_those_are_all(int $taken, int $held, bool $complete): void
    {
        $jan = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'jan@example.org', 'Jan Bakker', 'Jan B.');
        $oldest = new DateTimeImmutable('2026-01-01T00:00:00+00:00');
        for ($i = 0; $i < $taken; ++$i) {
            self::service(RecordingAuditEntryRepository::class)->add(AuditEntry::of(
                new AuditedAction('member.changed', 'member', $jan->id(), []),
                $jan->id(),
                'Jan B.',
                Channel::Web,
                $oldest->modify(\sprintf('+%d minutes', $i)),
            ));
        }

        $export = self::service(RunAs::class)
            ->member(
                new Actor($jan->id(), $jan->roles()),
                Channel::Web,
                static fn(): ExportOwnDataOutput => self::service(ExportOwnDataHandler::class)(new ExportOwnData()),
            )
        ;

        $newest = $oldest->modify(\sprintf('+%d minutes', $taken - 1));
        $this->assertSame([$held, $complete], [\count($export->activity), $export->activityComplete]);
        $this->assertEquals($newest, new DateTimeImmutable($export->activity[0]['occurredAt'] ?? ''));
    }

    #[Test]
    public function it_refuses_a_visitor_who_is_not_logged_in(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/me/export');

        self::assertResponseStatusCodeSame(401);
    }

    private static function piet(): Member
    {
        $piet = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'piet@example.org', 'Piet de Vries', 'Piet V.');
        $piet->changeContactDetails(PhoneNumber::fromString('020 999 8888'), 'Kerkstraat 9');

        return $piet;
    }

    /**
     * A walked round of both with a report by the member, a comment by each, a token of the member, and an entry of the member about the other.
     */
    private static function sharedRound(Member $jan, Member $piet): void
    {
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('2026-11-14T20:00:00+00:00')),
            $piet->id(),
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 3),
            new DateTimeImmutable('2026-11-01T12:00:00+00:00'),
        );
        $round->signUp($jan->id(), new DateTimeImmutable('2026-11-02T12:00:00+00:00'));
        $remarks = Outcome::create('Opmerkingen', OutcomeKind::Remarks);
        $round->submitReport($jan->id(), $remarks, 'Lantaarn kapot.', new DateTimeImmutable('2026-11-14T22:00:00+00:00'), Channel::Web);
        self::service(InMemoryRoundRepository::class)->add($round);
        $comments = self::service(InMemoryRoundCommentRepository::class);
        $comments->add(RoundComment::post($round, $jan->id(), 'Mooie avond.', new DateTimeImmutable('2026-11-15T09:00:00+00:00'), Channel::Web));
        $comments->add(RoundComment::post($round, $piet->id(), 'Tot de volgende keer.', new DateTimeImmutable('2026-11-15T10:00:00+00:00'), Channel::Web));
        self::service(InMemoryApiTokenRepository::class)->add(ApiToken::issue(
            $jan->id(),
            new TokenTerms('Script', [TokenScope::Read], new DateTimeImmutable('2027-01-01T00:00:00+00:00')),
            self::SECRET,
            new DateTimeImmutable('2026-11-01T10:00:00+00:00'),
        ));
        self::service(RecordingAuditEntryRepository::class)->add(AuditEntry::of(
            new AuditedAction('member.changed', 'member', $piet->id(), ['name' => ['old' => 'Piet de Vries', 'new' => 'Piet de Vries-Bakker']]),
            $jan->id(),
            'Ingelogd L.',
            Channel::Web,
            new DateTimeImmutable('2026-11-02T12:00:00+00:00'),
        ));
    }
}
