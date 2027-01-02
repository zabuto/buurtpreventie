<?php

declare(strict_types=1);

namespace App\Alpha\UseCase\KeepThing;

use Symfony\Component\HttpFoundation\Request;

/** Violates the input and handler rule: an input knows the HTTP request it came from. */
final class KeepThing
{
    public function __construct(public Request $request)
    {
    }
}
