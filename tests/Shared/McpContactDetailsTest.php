<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Settings\Domain\Setting;
use App\Shared\Domain\Role;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Support\McpFields;
use App\Tests\Support\McpTestCase;
use Mcp\Client;
use Mcp\Schema\Content\PromptMessage;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Content\TextResourceContents;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every answer of the MCP server against contact details.
 */
#[Group('functional')]
final class McpContactDetailsTest extends McpTestCase
{
    /**
     * A coordinator who also analyses and walks sees the most; even then no tool, resource or prompt gives a phone
     * number, address or email address: of a walker who consented to sharing them, of the association, or typed into
     * a note or comment.
     */
    #[Test]
    public function it_gives_no_contact_details_in_any_answer(): void
    {
        foreach (self::answers() as $source => $answer) {
            $this->assertDoesNotMatchRegularExpression(
                '/06 1234 5678|0612345678|06 9876 5432|Dorpsstraat|@example\.org/',
                $answer,
                \sprintf('%s gives a contact detail.', $source),
            );
        }
    }

    /**
     * The values above catch only what the sample data fill in. A field for a phone number, email address, address or
     * full name fails here even when it is empty, and so does a note or comment with text, so a tool added later
     * cannot pass by answering a member whose details are blank.
     */
    #[Test]
    public function it_gives_no_field_for_contact_details_or_typed_text_in_any_answer(): void
    {
        $fields = [];
        foreach (self::answers() as $source => $answer) {
            $fields = [...$fields, ...McpFields::forContactDetails($answer, $source)];
        }

        $this->assertSame([], $fields);
    }

    /**
     * The answer of every tool, resource and prompt, for a member who sees the most. A tool that changes a
     * round gets one on which it succeeds.
     *
     * @return array<string, string> the text of each answer by its source
     */
    private static function answers(): array
    {
        $browser = self::mcpBrowser();
        $member = self::member(Role::Walker, Role::Coordinator, Role::Analyst);
        self::token($member);
        self::service(InMemorySettingRepository::class)->add(Setting::of('contact.phone', '06 9876 5432'));
        self::service(InMemorySettingRepository::class)->add(Setting::of('contact.email', 'coordinator@example.org'));
        $arguments = self::toolArguments();
        self::round('2026-11-20T20:00:00+00:00', $member, self::walker('Anna D.'));
        $upcoming = ['roundId' => self::round('2026-11-21T20:00:00+00:00', self::walker('Els M.'))->id()->toRfc4122()];
        $unreported = ['roundId' => self::round('2026-11-13T20:00:00+00:00', $member, self::walker('Bo J.'))->id()->toRfc4122()];
        $own = [
            'sign_up_for_round' => $upcoming,
            'withdraw_from_round' => $upcoming,
            'report_round_result' => [...$unreported, 'note' => 'Bel me terug op 06 1234 5678.'],
        ];
        $client = self::connect($browser);

        $answers = ['get_round' => self::text($client->callTool('get_round', self::argumentsOf($client, 'get_round', $arguments)))];
        self::assertStringContainsString('Piet K.', $answers['get_round']);
        foreach ([...McpMatrixTest::MEMBER_TOOLS, ...McpMatrixTest::ANALYSIS_TOOLS, ...McpMatrixTest::WRITE_TOOLS] as $tool) {
            $result = $client->callTool($tool, self::argumentsOf($client, $tool, [...$arguments, ...($own[$tool] ?? [])]));
            self::assertFalse($result->isError, \sprintf('%s failed, so its answer holds nothing to check: %s', $tool, self::text($result)));
            $answers[$tool] = self::text($result);
        }
        self::assertStringContainsString('2026-11-20', $answers['my_rounds']);
        self::assertStringContainsString('2026-11-21', $answers['staffing_gaps']);

        return [...$answers, ...self::resources($client), ...self::prompts($client)];
    }

    /**
     * @return array<string, string> the text of every resource the server lists, by its address
     */
    private static function resources(Client $client): array
    {
        self::assertSame([], $client->listResourceTemplates()->resourceTemplates, 'A resource with a variable in its address is not read here.');

        $answers = [];
        foreach ($client->listResources()->resources as $resource) {
            $answers[$resource->uri] = \implode("\n", \array_map(
                static fn(mixed $content): string => $content instanceof TextResourceContents ? $content->text : '',
                $client->readResource($resource->uri)->contents,
            ));
        }
        self::assertArrayHasKey('buurtpreventie://config', $answers);

        return $answers;
    }

    /**
     * @return array<string, string> the text of every prompt the server lists, by its name
     */
    private static function prompts(Client $client): array
    {
        $answers = [];
        foreach ($client->listPrompts()->prompts as $prompt) {
            $arguments = 'monthly_report' === $prompt->name ? ['month' => '2026-11'] : [];
            $answers[$prompt->name] = \implode("\n", \array_map(
                static fn(PromptMessage $message): string => $message->content instanceof TextContent && \is_string($message->content->text)
                    ? $message->content->text
                    : '',
                $client->getPrompt($prompt->name, $arguments)->messages,
            ));
        }
        self::assertArrayHasKey('monthly_report', $answers);

        return $answers;
    }
}
