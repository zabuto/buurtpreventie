<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use PHPUnit\Event\Application\Finished;
use PHPUnit\Event\Application\FinishedSubscriber;

final readonly class RemoveRunFolder implements FinishedSubscriber
{
    public function __construct(
        private RunFolder $folder,
    ) {
    }

    #[Override]
    public function notify(Finished $event): void
    {
        $this->folder->remove();
    }
}
