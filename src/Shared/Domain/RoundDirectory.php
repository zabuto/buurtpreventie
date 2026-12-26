<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

/**
 * What other modules ask about rounds, implemented by the Patrol module, so they never reach into it.
 */
interface RoundDirectory
{
    /**
     * @param list<Uuid> $roundIds
     *
     * @return array<string, DateTimeImmutable> when each round starts, by RFC 4122 id; a deleted or unknown round is missing
     */
    public function startsOf(array $roundIds): array;
}
