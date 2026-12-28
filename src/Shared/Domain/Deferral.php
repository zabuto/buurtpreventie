<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Puts off work that whoever asked must not notice, such as a step only the address of a member takes: the time of the
 * answer would tell that there was one.
 */
interface Deferral
{
    /**
     * Runs the work for the same actor and on the same channel as the caller, who hears nothing of a failure.
     *
     * @param string $task names the work in the log when it fails
     * @param callable(): void $work
     */
    public function defer(string $task, callable $work): void;
}
