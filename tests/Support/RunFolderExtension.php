<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Gives the run a folder of its own and removes it at the end, failed tests or not.
 */
final readonly class RunFolderExtension implements Extension
{
    #[Override]
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriber(new RemoveRunFolder(RunFolder::create()));
    }
}
