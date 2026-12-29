<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\NotFound;
use Symfony\Component\Uid\Uuid;

interface RoundCommentRepository
{
    /**
     * Locks the comment for writing until the running transaction ends, so of two people who delete it at once the second
     * finds it gone.
     *
     * @throws NotFound
     */
    public function getForUpdate(Uuid $id): RoundComment;

    /**
     * Stores the round comment when the running transaction commits.
     */
    public function add(RoundComment $roundComment): void;

    public function remove(RoundComment $roundComment): void;

    /**
     * @return list<RoundComment> oldest first
     */
    public function forRound(Round $round): array;

    /**
     * @return list<RoundComment> oldest first
     */
    public function byAuthor(Uuid $authorId): array;
}
