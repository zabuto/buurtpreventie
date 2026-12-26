<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Image;

use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\Color;
use App\Settings\Domain\DefaultBrandIcon;
use App\Shared\Infrastructure\Image\HouseLogo;
use Override;

/**
 * The logo of the app on a full square, in the sizes of an uploaded icon.
 */
final readonly class GdDefaultBrandIcon implements DefaultBrandIcon
{
    public function __construct(
        private GdBrandImageConverter $converter,
    ) {
    }

    #[Override]
    public function png(int $size, Color $primary): string
    {
        return $this->converter->convert(BrandImageKind::Icon, new HouseLogo($primary->hex)->icon())[$size];
    }
}
