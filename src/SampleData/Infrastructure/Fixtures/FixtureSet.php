<?php

declare(strict_types=1);

namespace App\SampleData\Infrastructure\Fixtures;

use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag]
interface FixtureSet
{
    /**
     * @return string the name the load command takes, such as `demo`
     */
    public function name(): string;

    /**
     * Builds the set into an empty database; every date follows from now.
     *
     * @return list<string> what the developer needs to know afterwards, such as a secret made while loading
     */
    public function load(DateTimeImmutable $now): array;
}
