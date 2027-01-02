<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\ChangeRound;

use App\Patrol\Domain\Catalogue\MeetingPoint;
use App\Patrol\Domain\Catalogue\MeetingPointRepository;
use App\Patrol\Domain\Round\Reminders;
use App\Patrol\Domain\Round\Round;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\Domain\Round\RoundStart;
use App\Settings\UseCase\GetReminderLeadTime\GetReminderLeadTime;
use App\Settings\UseCase\GetReminderLeadTime\GetReminderLeadTimeHandler;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\Unchanged;
use App\Shared\Domain\WriteAction;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Changes a round that has not started. The other walkers get a mail about a new start or meeting point when they were
 * reminded of the round, as they count on what the reminder said, when the reminders of its day may have gone out
 * without it, or when those may come after the start they know, as they would wait for nobody then. Otherwise the
 * reminder tells it.
 */
#[WriteAction(authorization: 'round.change', audit: 'round.changed')]
final readonly class ChangeRoundHandler
{
    public function __construct(
        private RoundRepository $rounds,
        private MeetingPointRepository $meetingPoints,
        private Reminders $reminders,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Notifier $notifier,
        private Transaction $transaction,
        private ClockInterface $clock,
        private ExecutionContext $executionContext,
        private GetReminderLeadTimeHandler $leadTime,
        private ActingMember $actingMember,
    ) {
    }

    public function __invoke(ChangeRound $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $this->actingMember->ensureKeepsRolesUntilCommit('round.change');
            // Before the round, the order of planning one: the other way round, each could wait for the other.
            $newMeetingPoint = $input->meetingPointId instanceof Unchanged ? null : $this->meetingPoint($input->meetingPointId);
            $round = $this->rounds->getForUpdate(Uuid::fromString($input->roundId));
            $this->authorization->denyUnlessGranted('round.change', $round);

            $before = self::fields($round);
            $previousStart = $round->startsAt();
            $wasRemindedBeforeChange = $round->isReminded();
            $round->change(
                new RoundStart(
                    $input->startsAt instanceof Unchanged ? $round->startsAt() : new DateTimeImmutable($input->startsAt),
                    $input->meetingPointId instanceof Unchanged ? $round->meetingPoint() : $newMeetingPoint,
                    $input->startNote instanceof Unchanged ? $round->startNote() : $input->startNote,
                ),
                $this->clock->now(),
            );

            $changes = self::changes($before, self::fields($round));
            if ([] !== $changes) {
                $this->auditTrail->record(new AuditedAction('round.changed', 'round', $round->id(), $changes));
            }
            if (!\array_key_exists('startsAt', $changes) && !\array_key_exists('meetingPoint', $changes)) {
                return;
            }
            if ($wasRemindedBeforeChange || $this->remindersMayMiss($round, $previousStart)) {
                $this->tellOtherWalkers($round, $before['startsAt']);
            }
        });
    }

    private function remindersMayMiss(Round $round, DateTimeImmutable $previousStart): bool
    {
        $daysAhead = ($this->leadTime)(new GetReminderLeadTime())->daysAhead;

        return $this->reminders->mayMissChangeOf($round, $previousStart, $daysAhead, $this->clock->now());
    }

    private function tellOtherWalkers(Round $round, string $previousStartsAt): void
    {
        $actorId = $this->executionContext->actor()?->memberId;
        foreach ($round->walkerIds() as $walkerId) {
            if (null !== $actorId && $walkerId->equals($actorId)) {
                continue;
            }

            $this->notifier->send(new Notification($walkerId, 'round.changed', [
                'roundId' => $round->id()->toRfc4122(),
                'previousStartsAt' => $previousStartsAt,
            ]));
        }
    }

    private function meetingPoint(?string $id): ?MeetingPoint
    {
        if (null === $id) {
            return null;
        }

        return $this->meetingPoints->getForUpdate(Uuid::fromString($id));
    }

    /**
     * @return array{startsAt: string, meetingPoint: string|null, startNote: string|null}
     */
    private static function fields(Round $round): array
    {
        return [
            'startsAt' => $round->startsAt()->format(\DATE_ATOM),
            'meetingPoint' => $round->meetingPoint()?->id()->toRfc4122(),
            'startNote' => $round->startNote(),
        ];
    }

    /**
     * @param array<string, string|null> $before
     * @param array<string, string|null> $after with the fields of $before
     *
     * @return array<string, array{old: string|null, new: string|null}> the fields that differ
     */
    private static function changes(array $before, array $after): array
    {
        $changes = [];
        foreach ($after as $field => $value) {
            if ($value === $before[$field]) {
                continue;
            }

            $changes[$field] = ['old' => $before[$field], 'new' => $value];
        }

        return $changes;
    }
}
