<?php

declare(strict_types=1);

namespace App\Tests\Patrol\UseCase\GetRound;

use App\Membership\Domain\Member;
use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundStart;
use App\Patrol\Domain\Round\StaffingRule;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Fake\InMemoryOutcomeRepository;
use App\Tests\Patrol\Fake\InMemoryRoundRepository;
use App\Tests\Shared\Fake\RecordingAuditTrail;
use App\Tests\Support\ApiTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Uid\Uuid;

/**
 * What GET /rounds/{id} offers in `actions`. A round takes three walkers at most and two at least; the clock of the
 * kernel stands at 16 November 2026, 11:00 in Europe/Amsterdam.
 */
#[Group('functional')]
final class RoundActionsEndpointTest extends ApiTestCase
{
    private const string UPCOMING = '2026-11-20T21:00:00+00:00';
    private const string STARTED = '2026-11-16T09:30:00+00:00';
    private const string CREATED_AT = '2026-11-10T09:00:00+00:00';
    private const array REQUESTS = [
        'sign_up' => ['PUT', '/walkers/me', []],
        'withdraw' => ['DELETE', '/walkers/me', []],
        'change' => ['PATCH', '', ['startNote' => 'Bij de kerk']],
        'delete' => ['DELETE', '', []],
        'cancel' => ['POST', '/cancellation', []],
        'report' => ['POST', '/reports', ['outcomeId' => '{outcome}']],
        'comment' => ['POST', '/comments', ['text' => 'Mooie avond.']],
    ];

    /**
     * @return iterable<string, array{list<Role>, bool, int, string, list<string>}> the roles of the reader,
     *     whether they walk the round, the number of other walkers, the state of the round and what is offered
     */
    public static function rounds(): iterable
    {
        $walker = [Role::Walker];
        $coordinator = [Role::Coordinator];

        yield 'alone on a round to come' => [$walker, true, 0, 'to come', ['withdraw', 'change', 'delete', 'comment']];
        yield 'with a buddy on a round to come' => [$walker, true, 1, 'to come', ['withdraw', 'comment']];
        yield 'not on a round to come with room' => [$walker, false, 2, 'to come', ['sign_up']];
        yield 'not on a full round to come' => [$walker, false, 3, 'to come', []];
        yield 'coordinator who walks no rounds, before the start' => [$coordinator, false, 1, 'to come', ['change', 'delete', 'comment']];
        yield 'coordinator who walks too, before the start' => [
            [Role::Walker, Role::Coordinator],
            false,
            1,
            'to come',
            ['sign_up', 'change', 'delete', 'comment'],
        ];
        yield 'alone on a round that started' => [$walker, true, 0, 'started', ['cancel', 'comment']];
        yield 'with a buddy on a round that started' => [$walker, true, 1, 'started', ['cancel', 'report', 'comment']];
        yield 'not on a round that started' => [$walker, false, 2, 'started', []];
        yield 'coordinator after the start' => [$coordinator, false, 2, 'started', ['cancel', 'report', 'comment']];
        yield 'on a reported round' => [$walker, true, 1, 'reported', ['comment']];
        yield 'on a cancelled round' => [$walker, true, 1, 'cancelled', ['comment']];
    }

    /**
     * @param list<Role> $roles
     * @param list<string> $expected
     */
    #[DataProvider('rounds')]
    #[Test]
    public function it_offers_the_actions_that_fit_the_member_and_the_state_of_the_round(
        array $roles,
        bool $walks,
        int $others,
        string $state,
        array $expected,
    ): void {
        $client = self::client();
        $round = self::storedRound(self::actingAs($client, ...$roles), $walks, $others, $state);

        $client->request('GET', self::path($round));

        self::assertResponseIsSuccessful();
        $this->assertSame($expected, self::json($client)['actions'] ?? null);
    }

    /**
     * The frontend shows a button for each action offered and none for the rest. An action left out may still answer
     * 204, as signing up twice does, so what counts is the audit entry that every change leaves.
     *
     * @param list<Role> $roles
     * @param list<string> $offered
     */
    #[DataProvider('rounds')]
    #[Test]
    public function every_action_offered_changes_the_round_and_no_other_does(
        array $roles,
        bool $walks,
        int $others,
        string $state,
        array $offered,
    ): void {
        $effective = [];
        foreach (self::REQUESTS as $action => [$method, $part, $body]) {
            self::ensureKernelShutdown();
            $client = self::client();
            $round = self::storedRound(self::actingAs($client, ...$roles), $walks, $others, $state);
            $outcome = self::storedOutcome();

            $client->jsonRequest($method, self::path($round) . $part, \str_replace('{outcome}', $outcome->id()->toRfc4122(), $body));

            if ([] !== self::service(RecordingAuditTrail::class)->recorded) {
                $effective[] = $action;
            }
        }

        $this->assertSame($offered, $effective);
    }

    private static function client(): KernelBrowser
    {
        $client = self::createClient();
        $client->disableReboot();

        return $client;
    }

    private static function path(Round $round): string
    {
        return '/api/v1/rounds/' . $round->id()->toRfc4122();
    }

    private static function storedRound(Member $reader, bool $walks, int $others, string $state): Round
    {
        $createdAt = new DateTimeImmutable(self::CREATED_AT);
        $walkers = $walks ? [$reader->id()] : [];
        for ($other = 0; $other < $others; ++$other) {
            $walkers[] = Uuid::v7();
        }
        $first = $walkers[0] ?? $reader->id();
        $round = Round::plan(
            new RoundStart(new DateTimeImmutable('to come' === $state ? self::UPCOMING : self::STARTED)),
            $first,
            new StaffingRule(minimumWalkers: 2, maximumWalkers: 3),
            $createdAt,
        );
        foreach ($walkers as $walker) {
            $round->signUp($walker, $createdAt);
        }

        $afterTheStart = new DateTimeImmutable('2026-11-16T09:45:00+00:00');
        match ($state) {
            'reported' => $round->submitReport($first, self::storedOutcome(), null, $afterTheStart, Channel::Web),
            'cancelled' => $round->cancel('Onweer', $afterTheStart),
            default => null,
        };
        self::service(InMemoryRoundRepository::class)->add($round);

        return $round;
    }

    private static function storedOutcome(): Outcome
    {
        $outcome = Outcome::create('Rustig ' . Uuid::v7()->toRfc4122(), OutcomeKind::NothingToReport);
        self::service(InMemoryOutcomeRepository::class)->add($outcome);

        return $outcome;
    }
}
