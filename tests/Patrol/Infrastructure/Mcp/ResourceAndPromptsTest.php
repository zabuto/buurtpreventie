<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Mcp;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Catalogue\Outcome;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Settings\Domain\Setting;
use App\Tests\Patrol\Fake\InMemoryMeetingPointRepository;
use App\Tests\Patrol\Fake\InMemoryOutcomeRepository;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Support\McpTestCase;
use Mcp\Client;
use Mcp\Exception\RequestException;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Content\TextResourceContents;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('functional')]
final class ResourceAndPromptsTest extends McpTestCase
{
    #[Test]
    public function it_gives_the_association_staffing_and_choices_without_the_contact_of_the_coordinator(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        self::service(InMemorySettingRepository::class)->add(Setting::of('association.name', 'Buurtpreventie Voorbeeldwijk'));
        self::service(InMemorySettingRepository::class)->add(Setting::of('contact.phone', '06 9876 5432'));
        self::service(InMemoryMeetingPointRepository::class)->add(MeetingPoint::create('Speeltuin'));
        self::service(InMemoryOutcomeRepository::class)->add(Outcome::create('Inbraak', OutcomeKind::Incident));

        $contents = self::connect($browser)->readResource('buurtpreventie://config')->contents;

        $this->assertCount(1, $contents);
        $this->assertInstanceOf(TextResourceContents::class, $contents[0]);
        $this->assertSame('application/json', $contents[0]->mimeType);
        $config = \json_decode($contents[0]->text, associative: true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($config);
        $this->assertSame(
            ['associationName', 'language', 'minimumWalkers', 'maximumWalkers', 'meetingPoints', 'outcomes'],
            \array_keys($config),
        );
        $this->assertSame(['Buurtpreventie Voorbeeldwijk', 'nl', 2, 7], [
            $config['associationName'],
            $config['language'],
            $config['minimumWalkers'],
            $config['maximumWalkers'],
        ]);
        $this->assertStringNotContainsString('9876', $contents[0]->text);
    }

    #[Test]
    public function it_asks_for_a_monthly_overview_of_the_whole_local_month_from_counts_only(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $text = self::prompt(self::connect($browser), 'monthly_report', ['month' => '2026-10']);

        $this->assertStringContainsString('from 2026-10-01T00:00:00+02:00 and to 2026-11-01T00:00:00+01:00', $text);
        $this->assertStringContainsString('report_summary', $text);
        $this->assertStringContainsString('Write in Dutch.', $text);
    }

    /**
     * Whoever runs the prompt answers for the overview, so a number the model made up or worked out itself would pass
     * on as a fact; the reader checks it first, against the period and the tools it names.
     */
    #[Test]
    public function it_asks_for_a_draft_that_names_its_period_and_sources_and_invents_no_number(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $text = self::prompt(self::connect($browser), 'monthly_report', ['month' => '2026-10']);

        $this->assertStringContainsString(
            'Start with one line saying that this is a draft, which the reader checks before using it.',
            $text,
        );
        $this->assertStringContainsString('Name the period, 1 to 31 October 2026, and the tools the counts come from.', $text);
        $this->assertStringContainsString('Give only numbers a tool returned; do not calculate any yourself.', $text);
        $this->assertStringContainsString('When a count is missing, say so instead of guessing it.', $text);
    }

    #[Test]
    public function it_refuses_a_month_in_another_format(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $this->expectException(RequestException::class);

        self::connect($browser)->getPrompt('monthly_report', ['month' => 'oktober']);
    }

    #[Test]
    public function it_names_the_argument_that_a_prompt_misses(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $this->expectException(RequestException::class);
        $this->expectExceptionMessageIsOrContains('The argument "month" is missing.');

        self::connect($browser)->getPrompt('monthly_report');
    }

    #[Test]
    public function it_names_the_argument_that_a_prompt_does_not_have(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $this->expectException(RequestException::class);
        $this->expectExceptionMessageIsOrContains('The prompt has no argument "mnoth".');

        self::connect($browser)->getPrompt('plan_week', ['mnoth' => '2026-10']);
    }

    #[Test]
    public function it_plans_the_week_from_the_monday_after_today_in_english_for_an_english_association(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());
        self::service(InMemorySettingRepository::class)->add(Setting::of('app.language', 'en'));

        $text = self::prompt(self::connect($browser), 'plan_week');

        $this->assertStringContainsString('from 2026-11-23T00:00:00+01:00 to 2026-11-30T00:00:00+01:00', $text);
        $this->assertStringContainsString('Write in English.', $text);
    }

    #[Test]
    public function it_plans_the_week_from_the_day_asked(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $text = self::prompt(self::connect($browser), 'plan_week', ['weekStart' => '2027-03-25']);

        $this->assertStringContainsString('from 2027-03-25T00:00:00+01:00 to 2027-04-01T00:00:00+02:00', $text);
    }

    /**
     * @param array<string, string> $arguments
     */
    private static function prompt(Client $client, string $name, array $arguments = []): string
    {
        $messages = $client->getPrompt($name, $arguments)->messages;
        self::assertCount(1, $messages);
        self::assertInstanceOf(TextContent::class, $messages[0]->content);
        self::assertIsString($messages[0]->content->text);

        return $messages[0]->content->text;
    }
}
