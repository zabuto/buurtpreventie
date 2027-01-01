<?php

declare(strict_types=1);

namespace App\Tests\Audit\Fake;

use App\Audit\Domain\AuditEntry;
use App\Audit\Domain\AuditFilter;
use Symfony\Component\Uid\Uuid;

/**
 * The filter of the audit log over entries in memory, as DoctrineAuditEntryRepository has it in its query.
 */
final readonly class AuditFilterMatch
{
    public function __construct(
        private AuditFilter $filter,
    ) {
    }

    public function __invoke(AuditEntry $entry): bool
    {
        return (
            (null === $this->filter->member || self::isAboutMember($entry, $this->filter->member))
                && (null === $this->filter->action || $entry->action() === $this->filter->action)
                && (null === $this->filter->from || $entry->occurredAt() >= $this->filter->from)
                && (null === $this->filter->to || $entry->occurredAt() < $this->filter->to)
                && $entry->subjectType() !== $this->filter->exceptSubjectType
        );
    }

    private static function isAboutMember(AuditEntry $entry, Uuid $member): bool
    {
        return true === $entry->actorId()?->equals($member) || 'member' === $entry->subjectType() && $entry->subjectId()->equals($member);
    }
}
