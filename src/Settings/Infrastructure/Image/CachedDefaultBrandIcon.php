<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Image;

use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\Color;
use App\Settings\Domain\DefaultBrandIcon;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Keeps each icon it had drawn: drawing takes a large part of a second, and anyone can ask for the icon without a
 * login.
 */
#[AsAlias(DefaultBrandIcon::class)]
final readonly class CachedDefaultBrandIcon implements DefaultBrandIcon
{
    private const int THIRTY_DAYS = 30 * 86_400;

    public function __construct(
        #[Autowire(service: GdDefaultBrandIcon::class)]
        private DefaultBrandIcon $drawing,
        private CacheInterface $cache,
    ) {
    }

    #[Override]
    public function png(int $size, Color $primary): string
    {
        $version = (string) BrandImageKind::Icon->defaultVersion($primary);

        return $this->cache->get(\sprintf('default_icon.%s.%d', $version, $size), function (ItemInterface $item) use ($size, $primary): string {
            $item->expiresAfter(self::THIRTY_DAYS);

            return $this->drawing->png($size, $primary);
        });
    }
}
