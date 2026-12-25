<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mcp;

use App\Shared\Infrastructure\Http\Problem;
use App\Shared\Infrastructure\Http\ProblemResponses;
use Mcp\Capability\Registry\ElementReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Exception\ExceptionInterface;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Turns a failed tool call into a tool result with isError, carrying the same problem as REST would answer: code,
 * translated title, field errors and details. The model reads why a call failed and can correct it. Without this the
 * SDK answers every exception as an internal error. The SDK's own failures, such as an argument of the wrong type,
 * pass through to the SDK.
 */
final readonly class ProblemReferenceHandler implements ReferenceHandlerInterface
{
    public function __construct(
        private ReferenceHandlerInterface $inner,
        private ProblemResponses $problems,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[Override]
    public function handle(ElementReference $reference, array $arguments): mixed
    {
        if (!$reference instanceof ToolReference) {
            return $this->inner->handle($reference, $arguments);
        }

        try {
            return $this->inner->handle($reference, $arguments);
        } catch (ExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $throwable) {
            $problem = Problem::of($throwable);
            $this->log($reference->tool->name, $problem, $throwable);

            $body = $this->problems->body($problem->status, $problem->code, $problem->violations, self::details($problem));

            return new CallToolResult(
                [new TextContent(\json_encode($body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE))],
                isError: true,
                structuredContent: $body,
            );
        }
    }

    /**
     * The server sees an answer and no exception, so a failure and a refusal are logged here. The cause is
     * in the message, as the log takes only the values a message names.
     */
    private function log(string $tool, Problem $problem, Throwable $throwable): void
    {
        if (500 <= $problem->status) {
            $this->logger->error('MCP tool {tool} failed: {cause}', [
                'tool' => $tool,
                'cause' => \sprintf(
                    '%s "%s" at %s line %d',
                    $throwable::class,
                    $throwable->getMessage(),
                    \basename($throwable->getFile()),
                    $throwable->getLine(),
                ),
                'exception' => $throwable,
            ]);
        }
        if (Response::HTTP_FORBIDDEN === $problem->status) {
            $reason = '' === $throwable->getMessage() ? $problem->code : $throwable->getMessage();
            $this->logger->notice('MCP tool {tool} refused: {reason}', ['tool' => $tool, 'reason' => $reason]);
        }
    }

    /**
     * A tool result has no headers, so the seconds of a Retry-After go into the details, where the model reads them.
     *
     * @return array<string, scalar>
     */
    private static function details(Problem $problem): array
    {
        $retryAfter = $problem->headers['Retry-After'] ?? null;

        return null === $retryAfter ? $problem->details : [...$problem->details, 'retryAfter' => (int) $retryAfter];
    }
}
