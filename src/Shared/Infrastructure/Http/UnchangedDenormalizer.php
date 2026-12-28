<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Domain\Unchanged;
use Override;
use Symfony\Component\Serializer\Exception\UnsupportedException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Leaves every value of a merge patch to the other types of the field, as no client can send `Unchanged`. Without it the
 * serializer tries to create one from a list or object, and its failure hides which types the field takes.
 */
final readonly class UnchangedDenormalizer implements DenormalizerInterface
{
    /**
     * @param array<string, mixed> $context
     */
    #[Override]
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): never
    {
        throw new UnsupportedException('No client can send Unchanged.');
    }

    /**
     * @param array<string, mixed> $context
     */
    #[Override]
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return Unchanged::class === $type;
    }

    /**
     * @return array<class-string, bool>
     */
    #[Override]
    public function getSupportedTypes(?string $format): array
    {
        return [Unchanged::class => true];
    }
}
