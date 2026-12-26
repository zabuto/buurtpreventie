<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Version;

use App\Settings\Domain\AppVersion;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Reads the version from `VERSION` in the project root, which `tools/write-version.php` writes: shared hosting has no Git
 * to ask while the app runs.
 */
final readonly class FileAppVersion implements AppVersion
{
    private const string UNKNOWN = 'unknown';

    public function __construct(
        #[Autowire('%kernel.project_dir%/VERSION')]
        private string $file,
    ) {
    }

    #[Override]
    public function current(): string
    {
        $version = \is_file($this->file) ? \trim((string) \file_get_contents($this->file)) : '';

        return '' === $version ? self::UNKNOWN : $version;
    }
}
