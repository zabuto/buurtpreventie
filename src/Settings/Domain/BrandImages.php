<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use RuntimeException;

/**
 * The stored sizes of the uploaded logo and icon, outside the web folder.
 */
interface BrandImages
{
    /**
     * Checks the upload and stores every size of its kind at once, before any setting names them.
     *
     * @throws UnsupportedImage
     *
     * @return string the version in the names of the stored files
     */
    public function store(BrandImageKind $kind, string $content): string;

    /**
     * @return ?string the PNG, or null when no such file is stored
     *
     * @throws RuntimeException when a stored file cannot be read, so no empty image is served in its place
     */
    public function content(BrandImageFile $file): ?string;

    /**
     * Removes every size of one version; a size that is not there counts as removed. It runs once the change that
     * replaced the version is stored, so a size it cannot remove is logged and left, not thrown.
     */
    public function remove(BrandImageKind $kind, string $version): void;
}
