<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListOwnActivity;

use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditEntryRepository;
use App\Audit\Domain\EntryCursor;
use App\Audit\Domain\ReadableChanges;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use App\Shared\Domain\RoundDirectory;
use ArrayObject;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * What the member acting did, a page at a time. An entry about another member, such as a role an admin gave, keeps
 * the action but not who it was about or what changed: that is the other member's data. An entry about a round leaves
 * out which other member joined or left, and carries the start of that round, as the log holds its id only. A request
 * with an API token gets no entry about tokens, as those are managed in the browser only.
 */
#[ReadAction]
final readonly class ListOwnActivityHandler
{
    public const int PAGE_SIZE = 50;

    private const string ROUND = 'round';

    public function __construct(
        private AuditEntryRepository $entries,
        private RoundDirectory $rounds,
        private ExecutionContext $executionContext,
    ) {
    }

    /**
     * @throws AccessDenied when nobody acts
     */
    public function __invoke(ListOwnActivity $input): ListOwnActivityOutput
    {
        $memberId = $this->executionContext->actor()->memberId ?? throw AccessDenied::forAction('audit.list_own');

        $entries = $this->entries->byActor(
            $memberId,
            null === $input->before ? null : EntryCursor::fromString($input->before),
            self::PAGE_SIZE + 1,
            $this->executionContext->channel()->usesToken() ? AuditEntry::TOKEN_SUBJECT : null,
        );
        $onThisPage = \array_slice($entries, 0, self::PAGE_SIZE);
        $roundStarts = $this->roundStarts($onThisPage);
        $last = $onThisPage[\count($onThisPage) - 1] ?? null;

        return new ListOwnActivityOutput(
            \array_map(
                static fn(AuditEntry $entry): array => self::line($entry, $memberId, $roundStarts),
                $onThisPage,
            ),
            null === $last || \count($entries) <= self::PAGE_SIZE ? null : EntryCursor::of($last)->toString(),
        );
    }

    /**
     * @param list<AuditEntry> $entries
     *
     * @return array<string, DateTimeImmutable> by RFC 4122 id
     */
    private function roundStarts(array $entries): array
    {
        $roundIds = [];
        foreach ($entries as $entry) {
            if (self::ROUND !== $entry->subjectType()) {
                continue;
            }

            $roundIds[$entry->subjectId()->toRfc4122()] = $entry->subjectId();
        }

        return $this->rounds->startsOf(\array_values($roundIds));
    }

    /**
     * @param array<string, DateTimeImmutable> $roundStarts
     *
     * @return array{occurredAt: string, action: string, subjectType: string, subjectId: string|null, roundStartsAt: string|null, channel: string, changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>}
     */
    private static function line(AuditEntry $entry, Uuid $memberId, array $roundStarts): array
    {
        $aboutAnother = $entry->isAboutAnotherMemberThan($memberId);

        return [
            'occurredAt' => LocalTime::of($entry->occurredAt())->format(\DATE_ATOM),
            'action' => $entry->action(),
            'subjectType' => $entry->subjectType(),
            'subjectId' => $aboutAnother ? null : $entry->subjectId()->toRfc4122(),
            'roundStartsAt' => LocalTime::iso($roundStarts[$entry->subjectId()->toRfc4122()] ?? null),
            'channel' => $entry->channel()->value,
            'changes' => new ArrayObject(ReadableChanges::of($entry, $memberId)),
        ];
    }
}
