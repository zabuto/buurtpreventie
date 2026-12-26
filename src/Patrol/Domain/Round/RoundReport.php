<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Patrol\Domain\Catalogue\Outcome;
use App\Shared\Domain\Channel;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * The one report of a walked round: an outcome and, unless there was nothing to report, a note. A walker of the
 * round or a coordinator writes it; the author is fixed, so who may delete it never depends on who touched it last.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'round_report_round', columns: ['round_id'])]
#[ORM\Index(name: 'round_report_author', columns: ['author_id'])]
final readonly class RoundReport
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Round::class, inversedBy: 'reports')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Round $round,
        #[ORM\Column(type: 'uuid')]
        private Uuid $authorId,
        #[ORM\ManyToOne(targetEntity: Outcome::class)]
        #[ORM\JoinColumn(nullable: false)]
        private Outcome $outcome,
        ?string $note,
        #[ORM\Column(type: 'utc_datetime_immutable')]
        private DateTimeImmutable $reportedAt,
        #[ORM\Column(length: 10, nullable: true, enumType: Channel::class)]
        private ?Channel $channel,
    ) {
        $note = \trim($note ?? '');

        $this->id = Uuid::v7();
        $this->note = '' !== $note && $this->outcome->kind()->keepsNote() ? $note : null;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function round(): Round
    {
        return $this->round;
    }

    public function authorId(): Uuid
    {
        return $this->authorId;
    }

    public function outcome(): Outcome
    {
        return $this->outcome;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    public function reportedAt(): DateTimeImmutable
    {
        return $this->reportedAt;
    }

    /**
     * How it came in, so a reader sees when an AI app wrote it.
     *
     * @return Channel|null null when it was stored before the channel was kept
     */
    public function channel(): ?Channel
    {
        return $this->channel;
    }
}
