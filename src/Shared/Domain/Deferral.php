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
     * Runs the work as the system, on the channel of the caller, who hears nothing of a failure. An audit entry with
     * the caller as actor would show in their own activity that the work was done.
     *
     * @param string $task names the work in the log when it fails
     * @param callable(): void $work
     */
    public function defer(string $task, callable $work): void;
}
