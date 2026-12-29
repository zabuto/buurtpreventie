<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Notification;

use App\Shared\Domain\Deferral;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Infrastructure\Log\Cause;
use App\Shared\Infrastructure\Security\RunAs;
use Override;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs deferred work once the response has left. A failure is logged, not thrown: the answer is out by then, and an
 * error would stop the work that waits behind it.
 */
final readonly class AfterResponseDeferral implements Deferral
{
    public function __construct(
        private AfterResponse $afterResponse,
        private ExecutionContext $executionContext,
        private RunAs $runAs,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function defer(string $task, callable $work): void
    {
        $channel = $this->executionContext->channel();

        $this->afterResponse->run(function () use ($task, $work, $channel): void {
            try {
                $this->runAs->system($channel, $work);
            } catch (Throwable $exception) {
                $this->logger->error('Deferred task {task} failed: {cause}', [
                    'task' => $task,
                    'cause' => Cause::of($exception),
                    'exception' => $exception,
                ]);
            }
        });
    }
}
