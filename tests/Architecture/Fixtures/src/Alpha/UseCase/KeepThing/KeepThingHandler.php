<?php

declare(strict_types=1);

namespace App\Alpha\UseCase\KeepThing;

use App\Alpha\Infrastructure\ThingStore;

/** Violates the input and handler rule: a handler uses the infrastructure of its module instead of an interface. */
final class KeepThingHandler
{
    public function __construct(private ThingStore $store)
    {
    }

    public function __invoke(KeepThing $input): ThingStore
    {
        return $this->store;
    }
}
