<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Shared\Infrastructure\Log\SingleLineFormat;
use Override;
use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Keeps what the app logged, so a test can prove that a refusal reached the log and what it said.
 */
final class RecordingLogger extends AbstractLogger
{
    /** @var list<array{level: string, message: string, context: array<array-key, mixed>}> */
    public private(set) array $records = [];

    /**
     * @param array<array-key, mixed> $context
     */
    #[Override]
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => \is_string($level) ? $level : 'unknown', 'message' => (string) $message, 'context' => $context];
    }

    /**
     * @return list<string> each record as the error log shows it, which is without a value the message does not name
     */
    public function lines(): array
    {
        return \array_map(
            static fn(array $record): string => new SingleLineFormat()($record['level'], $record['message'], $record['context'], false),
            $this->records,
        );
    }
}
