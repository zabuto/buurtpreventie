<?php

declare(strict_types=1);

namespace App\Tests\Shared\Fake;

use App\Shared\Domain\RoundDirectory;
use DateTimeImmutable;
use Override;
use Symfony\Component\Uid\Uuid;

/**
 * Knows the rounds a test gives it and records which ids each question asks about.
 */
final class RecordingRoundDirectory implements RoundDirectory
{
    /** @var list<list<string>> the RFC 4122 ids per question */
    public array $asked = [];

    /**
     * @param array<string, DateTimeImmutable> $starts by RFC 4122 id
     */
    public function __construct(
        private readonly array $starts = [],
    ) {
    }

    #[Override]
    public function startsOf(array $roundIds): array
    {
        $ids = \array_map(static fn(Uuid $roundId): string => $roundId->toRfc4122(), $roundIds);
        $this->asked[] = $ids;

        return \array_intersect_key($this->starts, \array_flip($ids));
    }
}
