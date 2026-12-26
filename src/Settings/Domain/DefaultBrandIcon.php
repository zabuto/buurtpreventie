<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The logo of the app as an icon in the primary colour, for an association that uploaded none.
 */
interface DefaultBrandIcon
{
    /**
     * @param int $size one of the sizes of an icon rendition
     *
     * @return string a PNG, the same on every call with this colour
     */
    public function png(int $size, Color $primary): string;
}
