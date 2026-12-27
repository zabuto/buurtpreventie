<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The version of the app that runs, such as `v4.0.0` for a release and `v4.0.0+74466b0` for any other build.
 */
interface AppVersion
{
    /**
     * `unknown` when the build recorded none.
     */
    public function current(): string;
}
