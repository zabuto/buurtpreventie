<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Mcp;

use App\Identity\Domain\TokenScope;
use App\Tests\Support\McpTestCase;
use App\Tests\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Uid\Uuid;

/**
 * A failed tool call becomes the answer of the tool, so no exception reaches the listener that logs one for REST.
 */
#[Group('functional')]
final class ProblemReferenceHandlerTest extends McpTestCase
{
    #[Test]
    public function it_logs_a_refused_tool_call_as_a_notice(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member(), TokenScope::Read);

        $problem = self::failure(self::connect($browser), 'sign_up_for_round', ['roundId' => Uuid::v7()->toRfc4122()]);

        self::assertSame(403, $problem['status']);
        self::assertSame(['notice'], self::levelsAbout('sign_up_for_round'));
    }

    #[Test]
    public function it_logs_nothing_about_a_call_for_an_unknown_round(): void
    {
        $browser = self::mcpBrowser();
        self::token(self::member());

        $problem = self::failure(self::connect($browser), 'get_round', ['roundId' => Uuid::v7()->toRfc4122()]);

        self::assertSame(404, $problem['status']);
        self::assertSame([], self::levelsAbout('get_round'));
    }

    /**
     * @return list<string> the levels of what the app itself logged about the tool
     */
    private static function levelsAbout(string $tool): array
    {
        $about = \array_filter(
            self::service(RecordingLogger::class)->records,
            static fn(array $record): bool => ($record['context']['tool'] ?? null) === $tool,
        );

        return \array_column($about, 'level');
    }
}
