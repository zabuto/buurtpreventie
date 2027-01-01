<?php

declare(strict_types=1);

namespace App\Tests\Patrol\UseCase\GetRound;

use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\RoundComment;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Fake\InMemoryRoundCommentRepository;
use App\Tests\Support\McpTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('functional')]
final class GetRoundToolTest extends McpTestCase
{
    /**
     * A coordinator reads full names over REST, and a fellow walker the phone number of one who consented; over MCP
     * the walkers keep only id and display name.
     */
    #[Test]
    public function it_gives_the_rest_answer_without_the_full_name_and_phone_of_the_walkers(): void
    {
        $browser = self::mcpBrowser();
        $jan = self::member(Role::Walker, Role::Coordinator);
        self::token($jan);
        $round = self::round('2026-11-17T20:00:00+00:00', $jan, self::walker('Piet K.'));

        $described = self::call(self::connect($browser), 'get_round', ['roundId' => $round->id()->toRfc4122()]);

        $rest = self::rest($browser, '/api/v1/rounds/' . $round->id()->toRfc4122());
        $this->assertIsArray($rest['walkers']);
        $this->assertContains('Piet K. Fullname', self::column($rest['walkers'], 'name'));
        $rest['walkers'] = \array_map(
            static fn(mixed $walker): array => \is_array($walker) ? ['id' => $walker['id'], 'displayName' => $walker['displayName']] : [],
            $rest['walkers'],
        );
        $this->assertSame($rest, $described);
    }

    /**
     * A coordinator reads the note and the comments in the app; over MCP the report keeps its outcome only.
     */
    #[Test]
    public function it_gives_the_outcome_of_the_report_without_its_note_and_no_comments(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member(Role::Walker, Role::Coordinator));
        $piet = self::walker('Piet K.');
        $round = self::round('2026-11-14T20:00:00+00:00', $piet, self::walker('Kees V.'));
        $round->submitReport(
            $piet->id(),
            Outcome::create('Opmerkingen', OutcomeKind::Remarks),
            'Iemand bij nummer 4 keek in auto\'s.',
            new DateTimeImmutable('2026-11-15T08:00:00+00:00'),
            Channel::Web,
        );
        self::service(InMemoryRoundCommentRepository::class)->add(RoundComment::post(
            $round,
            $piet->id(),
            'Ik bel de wijkagent.',
            new DateTimeImmutable('2026-11-15T09:00:00+00:00'),
            Channel::Web,
        ));

        $described = self::call(self::connect($browser), 'get_round', ['roundId' => $round->id()->toRfc4122()]);

        $rest = self::rest($browser, '/api/v1/rounds/' . $round->id()->toRfc4122());
        $this->assertIsArray($rest['report']);
        $this->assertSame('Iemand bij nummer 4 keek in auto\'s.', $rest['report']['note']);
        $this->assertCount(1, (array) $rest['comments']);
        $this->assertSame([...$rest['report'], 'note' => null], $described['report']);
        $this->assertSame([], $described['comments']);
    }

    #[Test]
    public function it_answers_a_round_that_does_not_exist_with_not_found(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $problem = self::failure(self::connect($browser), 'get_round', ['roundId' => '0196b0a0-0000-7000-8000-000000000000']);

        $this->assertSame('urn:buurtpreventie:problem:not_found', $problem['type']);
    }
}
