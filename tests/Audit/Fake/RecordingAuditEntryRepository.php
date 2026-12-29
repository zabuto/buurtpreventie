<?php

declare(strict_types=1);

namespace App\Tests\Audit\Fake;

use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\AuditFilter;
use App\Audit\Domain\ChainLink;
use App\Audit\Domain\EntryCursor;
use LogicException;
use Override;
use Symfony\Component\Uid\Uuid;

/**
 * Holds the entries a test arranges, the head of the chain, and records whose name was erased; the bulk
 * updates and the lock on the head have their own database test.
 */
final class RecordingAuditEntryRepository implements AuditEntryRepository
{
    /** @var list<Uuid> */
    public array $erasedActorNames = [];

    /** @var list<AuditEntry> */
    private array $entries = [];

    private ChainLink $head;
    private bool $headIsLocked = false;

    public function __construct()
    {
        $this->head = ChainLink::start();
    }

    /**
     * Replaces a stored entry with another one, as someone with access to the database could; null removes it.
     */
    public function replace(AuditEntry $entry, ?AuditEntry $replacement): void
    {
        $index = \array_search($entry, $this->entries, strict: true);
        \assert(\is_int($index), 'Only a stored entry is replaced.');
        \array_splice($this->entries, $index, 1, null === $replacement ? [] : [$replacement]);
    }

    /**
     * @return list<AuditEntry>
     */
    public function all(): array
    {
        return $this->entries;
    }

    public function add(AuditEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    #[Override]
    public function byActor(Uuid $memberId, ?EntryCursor $before, int $limit, ?string $exceptSubjectType = null): array
    {
        $entries = \array_values(\array_filter(
            $this->entries,
            static fn(AuditEntry $entry): bool => true === $entry->actorId()?->equals($memberId),
        ));
        $entries = \array_values(\array_filter($entries, static fn(AuditEntry $entry): bool => $entry->subjectType() !== $exceptSubjectType));
        \usort(
            $entries,
            static fn(AuditEntry $a, AuditEntry $b): int => [$b->occurredAt(), $b->id()->toRfc4122()] <=> [$a->occurredAt(), $a->id()->toRfc4122()],
        );

        $ids = \array_map(static fn(AuditEntry $entry): string => $entry->id()->toRfc4122(), $entries);
        // The first page starts at the null, any other after the entry of the cursor.
        $offset = (int) \array_search($before?->id->toRfc4122(), [null, ...$ids], strict: true);

        return \array_slice($entries, $offset, $limit);
    }

    #[Override]
    public function bySubject(string $subjectType, Uuid $subjectId): array
    {
        $entries = \array_values(\array_filter(
            $this->entries,
            static fn(AuditEntry $entry): bool => $entry->subjectType() === $subjectType && $entry->subjectId()->equals($subjectId),
        ));
        \usort(
            $entries,
            static fn(AuditEntry $a, AuditEntry $b): int => [$a->occurredAt(), $a->id()->toRfc4122()] <=> [$b->occurredAt(), $b->id()->toRfc4122()],
        );

        return $entries;
    }

    #[Override]
    public function matching(AuditFilter $filter, int $offset, int $limit): array
    {
        $entries = \array_values(\array_filter($this->entries, new AuditFilterMatch($filter)));
        \usort(
            $entries,
            static fn(AuditEntry $a, AuditEntry $b): int => [$b->occurredAt(), $b->id()->toRfc4122()] <=> [$a->occurredAt(), $a->id()->toRfc4122()],
        );

        return \array_slice($entries, $offset, $limit);
    }

    #[Override]
    public function matchingOlderThan(?AuditEntry $last, AuditFilter $filter, int $limit): array
    {
        $entries = $this->matching($filter, 0, \PHP_INT_MAX);
        $position = null === $last ? 0 : 1 + (int) \array_search($last, $entries, strict: true);

        return \array_slice($entries, $position, $limit);
    }

    #[Override]
    public function countMatching(AuditFilter $filter): int
    {
        return \count(\array_filter($this->entries, new AuditFilterMatch($filter)));
    }

    #[Override]
    public function eraseActorName(Uuid $memberId): void
    {
        $this->refuseWithoutTheHead();
        $this->erasedActorNames[] = $memberId;
    }

    #[Override]
    public function eraseChangesAbout(Uuid $memberId): void
    {
        $this->refuseWithoutTheHead();
        $about = \array_filter(
            $this->entries,
            static fn(AuditEntry $entry): bool => match ($entry->subjectType()) {
                'member' => $entry->subjectId()->equals($memberId),
                'api_token' => true === $entry->actorId()?->equals($memberId),
                default => false,
            },
        );
        \array_map(static fn(AuditEntry $entry) => $entry->eraseChanges(), $about);
    }

    #[Override]
    public function isErased(Uuid $memberId): bool
    {
        $this->refuseWithoutTheHead();

        return \array_any(
            $this->entries,
            static fn(AuditEntry $entry): bool => 'audit.actor_name_erased' === $entry->action() && $entry->subjectId()->equals($memberId),
        );
    }

    #[Override]
    public function lockHead(): ChainLink
    {
        $this->headIsLocked = true;

        return $this->head;
    }

    private function refuseWithoutTheHead(): void
    {
        if (!$this->headIsLocked) {
            throw new LogicException('An erasure in the log is made and read under the lock on the head.');
        }
    }

    #[Override]
    public function append(AuditEntry $entry): void
    {
        $link = $entry->chainLink();
        if (null === $link) {
            throw new LogicException('Only a linked entry joins the chain.');
        }

        $this->entries[] = $entry;
        $this->head = $link;
    }

    #[Override]
    public function head(): ChainLink
    {
        return $this->head;
    }

    #[Override]
    public function chainAfter(int $position, int $limit): array
    {
        $entries = \array_values(\array_filter(
            $this->entries,
            static fn(AuditEntry $entry): bool => $entry->chainPosition() > $position,
        ));
        \usort($entries, static fn(AuditEntry $a, AuditEntry $b): int => $a->chainPosition() <=> $b->chainPosition());

        return \array_slice($entries, 0, $limit);
    }

    #[Override]
    public function firstBeforeStart(): ?int
    {
        $positions = \array_filter(
            \array_map(static fn(AuditEntry $entry): int => (int) $entry->chainPosition(), $this->entries),
            static fn(int $position): bool => $position < 1,
        );

        return [] === $positions ? null : \min($positions);
    }
}
