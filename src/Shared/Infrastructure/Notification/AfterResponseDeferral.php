<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Notification;

use App\Shared\Domain\Deferral;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Infrastructure\Log\Cause;
use App\Shared\Infrastructure\Security\RunAs;
use Override;
use Psr\Log\LoggerInterface;
use SensitiveParameter;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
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
        private TokenStorageInterface $tokenStorage,
        private RunAs $runAs,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function defer(string $task, callable $work): void
    {
        $token = $this->tokenStorage->getToken();
        $channel = $this->executionContext->channel();

        $this->afterResponse->run(function () use ($task, $work, $token, $channel): void {
            try {
                // A request without a token has no channel of its own once it has ended.
                null === $token ? $this->runAs->system($channel, $work) : $this->runWith($token, $work);
            } catch (Throwable $exception) {
                $this->logger->error('Deferred task {task} failed: {cause}', [
                    'task' => $task,
                    'cause' => Cause::of($exception),
                    'exception' => $exception,
                ]);
            }
        });
    }

    /**
     * The token itself and not RunAs, which would make a remembered session count as a recent login.
     *
     * @param callable(): void $work
     */
    private function runWith(#[SensitiveParameter] TokenInterface $token, callable $work): void
    {
        $previous = $this->tokenStorage->getToken();
        $this->tokenStorage->setToken($token);
        try {
            $work();
        } finally {
            $this->tokenStorage->setToken($previous);
        }
    }
}
