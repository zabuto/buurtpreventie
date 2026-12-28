<?php

declare(strict_types=1);

namespace App\Tests\Shared\Fake;

use App\Shared\Domain\Deferral;
use Override;

final class ImmediateDeferral implements Deferral
{
    #[Override]
    public function defer(string $task, callable $work): void
    {
        $work();
    }
}
