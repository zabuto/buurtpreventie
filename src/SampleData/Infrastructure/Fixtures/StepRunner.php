<?php

declare(strict_types=1);

namespace App\SampleData\Infrastructure\Fixtures;

use App\Shared\Domain\Channel;
use App\Shared\Infrastructure\Security\RunAs;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Takes a sample step at its moment on the timeline, as a member or the system, on the console unless told otherwise, so the audit log and
 * every date read as if people used the app.
 */
#[When(env: 'dev')]
#[When(env: 'test')]
final readonly class StepRunner
{
    public function __construct(
        private Timeline $timeline,
        private RunAs $runAs,
    ) {
    }

    /**
     * @template T
     *
     * @param callable(): T $step
     *
     * @return T
     */
    public function asMember(SampleMember $member, DateTimeImmutable $at, callable $step, Channel $channel = Channel::Console): mixed
    {
        return $this->timeline->at($at, fn(): mixed => $this->runAs->member($member->actor, $channel, $step));
    }

    /**
     * @template T
     *
     * @param callable(): T $step
     *
     * @return T
     */
    public function asSystem(DateTimeImmutable $at, callable $step): mixed
    {
        return $this->timeline->at($at, fn(): mixed => $this->runAs->system(Channel::Console, $step));
    }
}
