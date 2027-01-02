<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use RuntimeException;
use Symfony\Component\Uid\Uuid;

/**
 * An action of round-action.php in a process of its own, with a database connection of its own.
 */
final readonly class RacingAction
{
    /**
     * @param resource $process
     * @param resource $output
     * @param resource $errors
     */
    private function __construct(
        private mixed $process,
        private mixed $output,
        private mixed $errors,
    ) {
    }

    public static function start(string $action, Uuid $subject, Uuid $actor, ?Uuid $outcomeOrMember = null): self
    {
        $process = \proc_open(
            [\PHP_BINARY, __DIR__ . '/round-action.php', $action, $subject->toRfc4122(), $actor->toRfc4122(), $outcomeOrMember?->toRfc4122() ?? ''],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            [...\getenv(), 'APP_ENV' => 'test'],
        );
        if (false === $process) {
            throw new RuntimeException('The process of the racing action did not start.');
        }

        /** @var array{1: resource, 2: resource} $pipes */
        return new self($process, $pipes[1], $pipes[2]);
    }

    /**
     * Waits for the end of the process.
     *
     * @return array{string, string} what it printed, and its errors
     */
    public function end(): array
    {
        $output = \trim((string) \stream_get_contents($this->output));
        $errors = \trim((string) \stream_get_contents($this->errors));
        \proc_close($this->process);

        return [$output, $errors];
    }
}
