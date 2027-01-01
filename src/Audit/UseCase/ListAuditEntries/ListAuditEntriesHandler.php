<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListAuditEntries;

use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\AuditFilter;
use App\Audit\Domain\TooManyEntries;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use App\Shared\Domain\Transaction;
use ArrayObject;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Symfony\Component\Uid\Uuid;

/**
 * The whole audit log for the admin, newest first, narrowed to a member, an action and a period: a page at a time,
 * or every matching entry at once for a CSV file. IP addresses in it are shortened when recorded. A request with an API
 * token gets no entry about tokens, as those are managed in the browser only.
 */
#[ReadAction]
final readonly class ListAuditEntriesHandler
{
    public const int PAGE_SIZE = 50;

    public const int MOST_ENTRIES_AT_ONCE = 10_000;

    /**
     * Read in batches, so a CSV file never holds every entity of the log in memory at once.
     */
    private const int BATCH_SIZE = 500;

    public function __construct(
        private AuditEntryRepository $entries,
        private Authorization $authorization,
        private Transaction $transaction,
        private ClockInterface $clock,
        private ExecutionContext $executionContext,
    ) {
    }

    /**
     * @throws TooManyEntries for every entry at once when more match than one file may hold
     */
    public function __invoke(ListAuditEntries $input): ListAuditEntriesOutput
    {
        $this->authorization->denyUnlessGranted('audit.view');

        $filter = new AuditFilter(
            self::isEmpty($input->member) ? null : Uuid::fromString($input->member),
            self::isEmpty($input->action) ? null : $input->action,
            self::isEmpty($input->from) ? null : new DateTimeImmutable($input->from),
            self::isEmpty($input->to) ? null : new DateTimeImmutable($input->to),
            $this->executionContext->channel()->usesToken() ? AuditEntry::TOKEN_SUBJECT : null,
        );

        if ($input->allEntries) {
            return new ListAuditEntriesOutput($this->everyLine($this->endingBeforeThisSecond($filter)), null);
        }

        $page = \max(1, $input->page);
        $entries = $this->entries->matching($filter, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE + 1);

        return new ListAuditEntriesOutput(
            \array_map(self::line(...), \array_slice($entries, 0, self::PAGE_SIZE)),
            \count($entries) > self::PAGE_SIZE ? $page + 1 : null,
        );
    }

    /**
     * The log stores whole seconds: ending before the second of the request keeps out every entry of that second, as
     * another one can still be recorded in it.
     */
    private function endingBeforeThisSecond(AuditFilter $filter): AuditFilter
    {
        $now = $this->clock->now();
        $end = $now->setTime((int) $now->format('H'), (int) $now->format('i'), (int) $now->format('s'));
        if (null !== $filter->to && $filter->to <= $end) {
            return $filter;
        }

        return new AuditFilter($filter->member, $filter->action, $filter->from, $end, $filter->exceptSubjectType);
    }

    /**
     * Reads every line before the answer starts, in one transaction: the lines are those that were counted, and a
     * connection that drops halfway is an error rather than a file that ends early.
     *
     * @return list<array{
     *     occurredAt: string,
     *     action: string,
     *     actor: string,
     *     actorId: string|null,
     *     actorName: string|null,
     *     subjectType: string,
     *     subjectId: string,
     *     channel: string,
     *     changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>,
     * }>
     *
     * @throws TooManyEntries
     */
    private function everyLine(AuditFilter $filter): array
    {
        return $this->transaction->run(function () use ($filter): array {
            $count = $this->entries->countMatching($filter);
            if ($count > self::MOST_ENTRIES_AT_ONCE) {
                throw TooManyEntries::counted($count, self::MOST_ENTRIES_AT_ONCE);
            }

            $lines = [];
            $last = null;
            do {
                $batch = $this->entries->matchingOlderThan($last, $filter, self::BATCH_SIZE);
                foreach ($batch as $entry) {
                    $lines[] = self::line($entry);
                }
                $last = $batch[\count($batch) - 1] ?? null;
            } while (null !== $last && \count($batch) === self::BATCH_SIZE);

            return $lines;
        });
    }

    /**
     * @return array{
     *     occurredAt: string,
     *     action: string,
     *     actor: string,
     *     actorId: string|null,
     *     actorName: string|null,
     *     subjectType: string,
     *     subjectId: string,
     *     channel: string,
     *     changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>,
     * }
     */
    private static function line(AuditEntry $entry): array
    {
        return [
            'occurredAt' => LocalTime::of($entry->occurredAt())->format(\DATE_ATOM),
            'action' => $entry->action(),
            'actor' => match (true) {
                $entry->isBySystem() => 'system',
                null === $entry->actorName() => 'removed_member',
                default => 'member',
            },
            'actorId' => $entry->actorId()?->toRfc4122(),
            'actorName' => $entry->actorName(),
            'subjectType' => $entry->subjectType(),
            'subjectId' => $entry->subjectId()->toRfc4122(),
            'channel' => $entry->channel(),
            'changes' => new ArrayObject($entry->changes()),
        ];
    }

    /**
     * A form sends a filter it leaves empty as an empty value, which filters nothing.
     *
     * @phpstan-assert-if-false non-empty-string $value
     */
    private static function isEmpty(?string $value): bool
    {
        return null === $value || '' === $value;
    }
}
