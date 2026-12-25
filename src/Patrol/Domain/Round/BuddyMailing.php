<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * When a member last got a mail with the rounds that seek a buddy. Apart from the round, as a deleted round would take
 * the moment with it, and apart from the member, whose row every sign-up locks.
 */
#[ORM\Entity]
final readonly class BuddyMailing
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        public Uuid $memberId,
        #[ORM\Column(type: 'utc_datetime_immutable')]
        public DateTimeImmutable $lastSentAt,
    ) {
    }
}
