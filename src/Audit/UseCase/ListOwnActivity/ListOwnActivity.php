<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListOwnActivity;

use App\Audit\Domain\EntryCursor;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A page of what the member acting did, newest first.
 */
final readonly class ListOwnActivity
{
    public function __construct(
        /** Where the page starts: `next` of the page before, or nothing for the newest entries. */
        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Regex(EntryCursor::PATTERN, htmlPattern: '')]
        public ?string $before = null,
        /** Entries on a page; a request cannot set it. */
        #[Ignore]
        public int $pageSize = ListOwnActivityHandler::PAGE_SIZE,
    ) {
    }
}
