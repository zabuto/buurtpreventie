<?php

declare(strict_types=1);

namespace App\Tests\Shared\Fake;

use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Channel;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\Transaction;
use Override;
use Throwable;

/**
 * Keeps every action once the outermost run of the transaction commits, as the real trail does: outside a run it throws,
 * and a run that fails leaves nothing. In a kernel it also keeps the channel the action came in through, which the real
 * trail takes from the same execution context.
 */
final class RecordingAuditTrail implements AuditTrail
{
    /** @var list<AuditedAction> */
    public array $recorded = [];

    /** @var list<Channel> */
    public array $channels = [];

    /** What goes wrong with the next actions, such as a database that is gone. */
    public ?Throwable $failure = null;

    public function __construct(
        private readonly Transaction $transaction,
        private readonly ?ExecutionContext $context = null,
    ) {
    }

    #[Override]
    public function record(AuditedAction $action): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }

        $channel = $this->context?->channel();
        $this->transaction->beforeCommit(function () use ($action, $channel): void {
            $this->recorded[] = $action;
            if (null !== $channel) {
                $this->channels[] = $channel;
            }
        });
    }
}
