<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Mcp;

use App\Identity\Infrastructure\Security\InsufficientScope;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\NotFound;
use App\Shared\Infrastructure\Http\ProblemResponses;
use App\Shared\Infrastructure\Mcp\ProblemReferenceHandler;
use App\Tests\Support\RecordingLogger;
use LogicException;
use Mcp\Capability\Registry\ElementReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Schema\Tool;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Uid\Uuid;
use Throwable;

/**
 * A failed tool call becomes the answer of the tool, so no exception reaches the listener that logs one for REST.
 */
final class ProblemReferenceHandlerTest extends TestCase
{
    /**
     * @return iterable<string, array{Throwable, list<array{string, string}>}>
     */
    public static function failures(): iterable
    {
        yield 'a refusal by a voter names the action' => [
            AccessDenied::forAction('round.view_statistics'),
            [['notice', 'MCP tool sample refused: Access denied for "round.view_statistics".']],
        ];
        yield 'a refusal by the scope of the token names the problem' => [
            new InsufficientScope(),
            [['notice', 'MCP tool sample refused: insufficient_scope']],
        ];
        yield 'an unknown item is an answer' => [NotFound::forId('round', Uuid::v7()), []];
    }

    /**
     * @param list<array{string, string}> $expected
     */
    #[DataProvider('failures')]
    #[Test]
    public function it_logs_a_refusal_with_its_reason_and_no_other_answer(Throwable $failure, array $expected): void
    {
        $this->assertSame($expected, $this->loggedAfter($failure));
    }

    /**
     * The log takes only what the message names, so the cause has to be in it. The text of the exception stays out, as it
     * can hold the address of a member.
     */
    #[Test]
    public function it_logs_what_broke_and_where(): void
    {
        $failure = new LogicException('Duplicate entry jan@example.org.');

        $this->assertSame(
            [['error', 'MCP tool sample failed: LogicException (code 0) at ProblemReferenceHandlerTest.php line ' . $failure->getLine()]],
            $this->loggedAfter($failure),
        );
    }

    /**
     * @return list<array{string, string}> the level and the message with its values
     */
    private function loggedAfter(Throwable $failure): array
    {
        $logger = new RecordingLogger();
        $failing = new readonly class($failure) implements ReferenceHandlerInterface {
            public function __construct(
                private Throwable $failure,
            ) {
            }

            /**
             * @param array<string, mixed> $arguments
             */
            #[Override]
            public function handle(ElementReference $reference, array $arguments): never
            {
                throw $this->failure;
            }
        };

        new ProblemReferenceHandler($failing, new ProblemResponses(new IdentityTranslator()), $logger)->handle(
            new ToolReference(new Tool('sample', null, ['type' => 'object', 'properties' => [], 'required' => []], null, null), static fn(): null => null),
            [],
        );

        return \array_map(static function (array $record): array {
            $values = \array_filter($record['context'], \is_string(...));

            return [
                $record['level'],
                \strtr($record['message'], \array_combine(\array_map(static fn(int|string $key): string => '{' . $key . '}', \array_keys($values)), $values)),
            ];
        }, $logger->records);
    }
}
