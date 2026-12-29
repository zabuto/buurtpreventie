<?php

declare(strict_types=1);

namespace App\Patrol\Domain\Round;

use App\Shared\Domain\NotFound;
use Symfony\Component\Uid\Uuid;

/**
 * Reports are stored and removed through their round; this repository only finds one by id.
 */
interface RoundReportRepository
{
    /**
     * Locks the report for writing until the running transaction ends, so of two people who delete it at once the second
     * finds it gone.
     *
     * @throws NotFound
     */
    public function getForUpdate(Uuid $id): RoundReport;

    /**
     * @return list<RoundReport> oldest first
     */
    public function byAuthor(Uuid $authorId): array;
}
