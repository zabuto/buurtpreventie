<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\Text;

use App\Settings\Domain\SettingName;
use App\Settings\Domain\StandardTexts;
use Override;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Reads the standard texts from translations/settings.<locale>.yaml, keyed by setting name.
 */
final readonly class TranslatedStandardTexts implements StandardTexts
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function of(SettingName $name, string $language): string
    {
        return \rtrim($this->translator->trans($name->value, [], 'settings', $language), "\n");
    }
}
