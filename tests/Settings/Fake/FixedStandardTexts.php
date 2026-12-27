<?php

declare(strict_types=1);

namespace App\Tests\Settings\Fake;

use App\Settings\Domain\SettingName;
use App\Settings\Domain\StandardTexts;
use Override;

/**
 * Gives "Standard <setting name> in <language>" for every text, so a test sees which setting a standard text stands in
 * for, and in which language.
 */
final readonly class FixedStandardTexts implements StandardTexts
{
    #[Override]
    public function of(SettingName $name, string $language): string
    {
        return \sprintf('Standard %s in %s', $name->value, $language);
    }
}
