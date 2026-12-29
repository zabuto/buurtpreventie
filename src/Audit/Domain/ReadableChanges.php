<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use Symfony\Component\Uid\Uuid;

/**
 * What a member may read of the changes in an entry of their own. Which other member joined or left a round stays out,
 * as does everything about another member.
 */
final readonly class ReadableChanges
{
    /** The fields that hold the id of a member, in entries about something else than a member. */
    private const array MEMBER_FIELDS = ['walker', 'firstWalker'];

    /**
     * @return array<string, array{old: scalar|null, new: scalar|null}>
     */
    public static function of(AuditEntry $entry, Uuid $memberId): array
    {
        if ($entry->isAboutAnotherMemberThan($memberId)) {
            return [];
        }

        return \array_filter(
            $entry->changes(),
            static fn(array $change, string $field): bool => !\in_array($field, self::MEMBER_FIELDS, strict: true) || self::namesNobodyBut($memberId, $change),
            \ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @param array{old: scalar|null, new: scalar|null} $change
     */
    private static function namesNobodyBut(Uuid $memberId, array $change): bool
    {
        return [] === \array_diff(\array_filter($change, \is_string(...)), [$memberId->toRfc4122()]);
    }
}
