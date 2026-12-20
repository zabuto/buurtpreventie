<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use LogicException;
use Symfony\Component\Uid\Uuid;

/**
 * A message for one member. The type and parameters say what to tell; the notifier decides how and in which
 * language, so the domain holds no message texts.
 */
final readonly class Notification
{
    /**
     * @param string $type such as round.reminder
     * @param array<string, string|int> $parameters
     */
    public function __construct(
        public Uuid $recipientId,
        public string $type,
        public array $parameters = [],
    ) {
    }

    /**
     * @throws LogicException when the sender left the parameter out, a mistake in the code rather than in the message
     */
    public function text(string $name): string
    {
        return (string) ($this->parameters[$name] ?? throw $this->missing($name));
    }

    /**
     * @throws LogicException when the sender left the parameter out, a mistake in the code rather than in the message
     */
    public function number(string $name): int
    {
        return (int) ($this->parameters[$name] ?? throw $this->missing($name));
    }

    private function missing(string $name): LogicException
    {
        return new LogicException(\sprintf('Notification %s has no parameter "%s".', $this->type, $name));
    }
}
