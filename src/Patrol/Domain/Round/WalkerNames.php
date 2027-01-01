<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberProfile;
use Symfony\Component\Uid\Uuid;

/**
 * Who walks a round, for a list of rounds: display names only, which every member may see. The directory is asked once
 * for all rounds together, because a question per round slows a list down with its length.
 */
final readonly class WalkerNames
{
    public function __construct(
        private MemberDirectory $memberDirectory,
    ) {
    }

    /**
     * @param list<Round> $rounds
     *
     * @return array<string, list<string>> the active walkers by RFC 4122 round id, earliest joined first
     */
    public function perRound(array $rounds): array
    {
        $walkerIds = \array_merge(...\array_map(static fn(Round $round): array => $round->walkerIds(), $rounds));
        $profiles = $this->memberDirectory->profilesOf($walkerIds);

        $names = [];
        foreach ($rounds as $round) {
            $names[$round->id()->toRfc4122()] = self::activeNames($round->walkerIds(), $profiles);
        }

        return $names;
    }

    /**
     * @param list<Uuid> $walkerIds
     * @param array<string, MemberProfile> $profiles
     *
     * @return list<string>
     */
    private static function activeNames(array $walkerIds, array $profiles): array
    {
        $names = [];
        foreach ($walkerIds as $walkerId) {
            $profile = $profiles[$walkerId->toRfc4122()] ?? null;
            if (null === $profile?->displayName || !$profile->active) {
                continue;
            }

            $names[] = $profile->displayName;
        }

        return $names;
    }
}
