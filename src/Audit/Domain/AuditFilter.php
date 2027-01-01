<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * What the admin narrows the audit log to; a null field narrows nothing.
 */
final readonly class AuditFilter
{
    /**
     * @param Uuid|null $member entries the member made, and entries about the member
     * @param DateTimeImmutable|null $from from this moment on
     * @param DateTimeImmutable|null $to before this moment
     * @param string|null $exceptSubjectType leaves out every entry about this type of subject
     */
    public function __construct(
        public ?Uuid $member = null,
        public ?string $action = null,
        public ?DateTimeImmutable $from = null,
        public ?DateTimeImmutable $to = null,
        public ?string $exceptSubjectType = null,
    ) {
    }
}
