<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Php\PhpRequirement;

// Composer loads this file with its autoloader (autoload.files in composer.json), before anything of the app runs.
PhpRequirement::check(\PHP_VERSION);
