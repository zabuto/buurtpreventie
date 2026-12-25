<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Mcp;

use Doctrine\ORM\EntityManagerInterface;
use Mcp\Capability\Registry\ElementReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Override;

/**
 * Starts every call with an empty entity manager. The process of mcp:server answers many calls, and Doctrine gives an
 * entity it holds as first read, whatever the app changed in the meantime.
 */
final readonly class FreshDataReferenceHandler implements ReferenceHandlerInterface
{
    public function __construct(
        private ReferenceHandlerInterface $inner,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[Override]
    public function handle(ElementReference $reference, array $arguments): mixed
    {
        $this->entityManager->clear();

        return $this->inner->handle($reference, $arguments);
    }
}
