<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * The place of an entry in a list that is newest first: where the next page starts, whatever was recorded since the page
 * before. The log stores whole seconds, so the id decides within one.
 */
final readonly class EntryCursor
{
    public const string PATTERN = '/^\d{10}-[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/D';

    private function __construct(
        public DateTimeImmutable $occurredAt,
        public Uuid $id,
    ) {
    }

    public static function of(AuditEntry $entry): self
    {
        return new self($entry->occurredAt(), $entry->id());
    }

    /**
     * @param string $cursor fits PATTERN, as toString() gives it
     */
    public static function fromString(string $cursor): self
    {
        [$timestamp, $id] = \explode('-', $cursor, 2);

        return new self(new DateTimeImmutable('@' . $timestamp), Uuid::fromString($id));
    }

    public function toString(): string
    {
        return $this->occurredAt->getTimestamp() . '-' . $this->id->toRfc4122();
    }
}
