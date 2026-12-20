<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mail;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Every mail composer of the app, by the type of message it writes.
 */
final readonly class MailComposers
{
    /** @var array<string, MailComposer> */
    private array $byType;

    /**
     * @param iterable<MailComposer> $composers
     *
     * @throws LogicException for two mails of one type, which would leave the choice to the order of the services
     */
    public function __construct(
        #[AutowireIterator(MailComposer::class)]
        iterable $composers,
    ) {
        $byType = [];
        foreach ($composers as $composer) {
            $type = $composer->type();
            if (\array_key_exists($type, $byType)) {
                throw new LogicException(\sprintf('Two mails for messages of type "%s".', $type));
            }

            $byType[$type] = $composer;
        }

        $this->byType = $byType;
    }

    /**
     * @throws LogicException for a type without a mail, a mistake in the code rather than in the message
     */
    public function for(string $type): MailComposer
    {
        return $this->byType[$type] ?? throw new LogicException(\sprintf('No mail for messages of type "%s".', $type));
    }

    /**
     * @return list<string> in order
     */
    public function types(): array
    {
        $types = \array_keys($this->byType);
        \sort($types);

        return $types;
    }
}
