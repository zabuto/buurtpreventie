<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Notification;

use Closure;
use Override;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Holds slow work until the response of the running request has left, so nobody waits for it and the time of an answer
 * does not tell whether there was any. Outside a request, such as in a console command, the work runs at once.
 *
 * The response leaves first on PHP-FPM and LiteSpeed, so the installation guide asks for one of them; elsewhere the
 * connection stays open until the work is done.
 */
final class AfterResponse implements ResetInterface
{
    /** @var list<Closure(): void> */
    private array $waiting = [];

    public function __construct(
        private readonly RequestStack $requests,
    ) {
    }

    /**
     * @param Closure(): void $work handles its own failure: the response has left by then
     */
    public function run(Closure $work): void
    {
        if (null === $this->requests->getMainRequest()) {
            $work();

            return;
        }

        $this->waiting[] = $work;
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function finish(): void
    {
        $waiting = $this->waiting;
        $this->waiting = [];
        foreach ($waiting as $work) {
            $work();
        }
    }

    #[Override]
    public function reset(): void
    {
        $this->waiting = [];
    }
}
