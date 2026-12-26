<?php

declare(strict_types=1);

namespace App\Tests\Settings\Fake;

use App\Settings\Domain\AppVersion;
use Override;

/**
 * The version of a build after the release v4.0.0, whatever version the checkout itself has.
 */
final readonly class FixedAppVersion implements AppVersion
{
    #[Override]
    public function current(): string
    {
        return 'v4.0.0+74466b0';
    }
}
