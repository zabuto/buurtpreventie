<?php

declare(strict_types=1);

namespace App\Tests\Audit\UseCase\ListOwnActivity;

use App\Audit\Domain\AuditEntry;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\Channel;
use App\Tests\Audit\Fake\RecordingAuditEntryRepository;
use App\Tests\Patrol\Domain\Round\RoundFixture;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Support\ApiTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('functional')]
final class ListOwnActivityControllerTest extends ApiTestCase
{
    #[Test]
    public function it_shows_the_member_logged_in_their_own_activity(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);
        self::service(RecordingAuditEntryRepository::class)->add(AuditEntry::of(
            new AuditedAction('member.consent_changed', 'member', $member->id()),
            $member->id(),
            'Ingelogd L.',
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00'),
        ));

        $client->request('GET', '/api/v1/me/activity');

        self::assertResponseIsSuccessful();
        /** @var array{entries: list<array{action: string}>} $activity */
        $activity = self::json($client);
        $this->assertSame(['member.consent_changed'], \array_column($activity['entries'], 'action'));
    }

    #[Test]
    public function it_dates_an_entry_about_a_round_with_the_start_of_that_round(): void
    {
        $client = self::createClient();
        $member = self::actingAs($client);
        $round = RoundFixture::withWalkers($member->id(), 1);
        self::service(InMemoryRoundRepository::class)->add($round);
        self::service(RecordingAuditEntryRepository::class)->add(AuditEntry::of(
            new AuditedAction('round.created', 'round', $round->id()),
            $member->id(),
            'Ingelogd L.',
            Channel::Web,
            new DateTimeImmutable('2026-11-15T12:00:00+00:00'),
        ));

        $client->request('GET', '/api/v1/me/activity');

        /** @var array{entries: list<array{roundStartsAt: string|null}>} $activity */
        $activity = self::json($client);
        $this->assertSame(['2026-11-20T22:00:00+01:00'], \array_column($activity['entries'], 'roundStartsAt'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unusableStarts(): iterable
    {
        yield 'empty' => [''];
        yield 'the number of a page' => ['2'];
        yield 'an id alone' => ['019a8b3c-0000-7000-8000-000000000001'];
        yield 'a line break after it' => ['1763208000-019a8b3c-0000-7000-8000-000000000001%0A'];
    }

    #[DataProvider('unusableStarts')]
    #[Test]
    public function it_refuses_a_start_that_no_page_gave(string $before): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->request('GET', '/api/v1/me/activity?before=' . $before);

        self::assertResponseStatusCodeSame(422);
    }

    #[Test]
    public function it_refuses_a_visitor_who_is_not_logged_in(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/me/activity');

        self::assertResponseStatusCodeSame(401);
    }
}
