<?php

declare(strict_types=1);

namespace App\Alpha\UseCase\SaveThing;

use Doctrine\Persistence\ObjectManager;

/** Violates the input and handler rule: a handler uses the object manager of Doctrine, not a repository interface. */
final class SaveThingHandler
{
    public function __construct(private ObjectManager $objectManager)
    {
    }

    public function __invoke(SaveThing $input): void
    {
        $this->objectManager->flush();
    }
}
