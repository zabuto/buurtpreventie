<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mcp;

use App\Shared\Infrastructure\Http\UnknownFields;
use Mcp\Capability\Registry\ElementReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ToolReference;
use Override;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Refuses an argument the tool does not have, as REST refuses an unknown field of a body. The SDK drops such an argument
 * in silence, so a client that misspells one, or names another member, would read a success while the tool did something
 * else than asked.
 */
final readonly class KnownArgumentsReferenceHandler implements ReferenceHandlerInterface
{
    /** What the SDK adds to the arguments of the client. */
    private const array ADDED = ['_session' => true, '_request' => true];

    public function __construct(
        private ReferenceHandlerInterface $inner,
        private UnknownFields $unknownFields,
    ) {
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws UnprocessableEntityHttpException with an error per unknown argument
     */
    #[Override]
    public function handle(ElementReference $reference, array $arguments): mixed
    {
        if ($reference instanceof ToolReference) {
            $unknown = \array_diff_key($arguments, self::ADDED, (array) ($reference->tool->inputSchema['properties'] ?? []));
            if ([] !== $unknown) {
                throw $this->unknownFields->refusal(\array_map(strval(...), \array_keys($unknown)));
            }
        }

        return $this->inner->handle($reference, $arguments);
    }
}
