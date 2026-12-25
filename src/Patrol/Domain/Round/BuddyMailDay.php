<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/**
 * A calendar day on the local clock on which the mail on open rounds had its turn, also when there was nothing to mail.
 */
#[ORM\Entity]
final readonly class BuddyMailDay
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'date_immutable')]
        public DateTimeImmutable $localDay,
    ) {
    }
}
