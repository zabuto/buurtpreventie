<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mcp;

use App\Shared\Infrastructure\Http\UnknownFields;
use Mcp\Capability\Registry\ElementReference;
use Mcp\Capability\Registry\PromptReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ToolReference;
use Mcp\Exception\PromptGetException;
use Override;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Refuses an argument the tool or prompt does not have, as REST refuses an unknown field of a body. The SDK drops such an
 * argument in silence, so a client that misspells one, or names another member, would read a success while the tool did something
 * else than asked. A prompt that misses a required argument says which one, where the SDK reports an error of the app.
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
     * @throws UnprocessableEntityHttpException with an error per unknown argument of a tool
     * @throws PromptGetException for a prompt with an unknown argument, or without one it requires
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

        if ($reference instanceof PromptReference) {
            self::refuseUnknown($reference, $arguments);
            self::refuseMissing($reference, $arguments);
        }

        return $this->inner->handle($reference, $arguments);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws PromptGetException
     */
    private static function refuseUnknown(PromptReference $reference, array $arguments): void
    {
        $known = \array_column($reference->prompt->arguments ?? [], null, 'name');
        $unknown = \array_key_first(\array_diff_key($arguments, self::ADDED, $known));
        if (null !== $unknown) {
            throw new PromptGetException(\sprintf('The prompt has no argument "%s".', $unknown));
        }
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @throws PromptGetException
     */
    private static function refuseMissing(PromptReference $reference, array $arguments): void
    {
        foreach ($reference->prompt->arguments ?? [] as $argument) {
            if (true === $argument->required && null === ($arguments[$argument->name] ?? null)) {
                throw new PromptGetException(\sprintf('The argument "%s" is missing.', $argument->name));
            }
        }
    }
}
