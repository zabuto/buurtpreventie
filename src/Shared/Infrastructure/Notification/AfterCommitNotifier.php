<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Notification;

use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Log\Cause;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Hands each notification on once the change it is about has been committed, so an undone change never sends a
 * message, and in a request once the response has left. A delivery that fails is logged, not thrown: the change is
 * stored, and an error would stop the messages to everyone after them.
 */
final readonly class AfterCommitNotifier implements Notifier
{
    public function __construct(
        #[Autowire(service: MailNotifier::class)]
        private Notifier $delivery,
        private Transaction $transaction,
        private AfterResponse $afterResponse,
        private LoggerInterface $logger,
    ) {
    }

    #[Override]
    public function send(Notification $notification): void
    {
        $this->transaction->afterCommit(function () use ($notification): void {
            $this->afterResponse->run(fn() => $this->deliver($notification));
        });
    }

    private function deliver(Notification $notification): void
    {
        try {
            $this->delivery->send($notification);
        } catch (Throwable $exception) {
            $this->logger->error('Notification {type} for member {recipient} not delivered: {cause}', [
                'type' => $notification->type,
                'recipient' => $notification->recipientId->toRfc4122(),
                'cause' => Cause::of($exception),
                'exception' => $exception,
            ]);
        }
    }
}
