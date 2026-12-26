<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Text;

use App\Settings\Domain\SettingName;
use App\Settings\Domain\StandardTexts;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('integration')]
final class TranslatedStandardTextsTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{SettingName, non-empty-string}>
     */
    public static function texts(): iterable
    {
        yield 'welcome in Dutch' => [SettingName::WelcomeTextNl, 'Welkom bij de buurtpreventie. '];
        yield 'welcome in English' => [SettingName::WelcomeTextEn, 'Welcome to the neighbourhood watch. '];
        yield 'emergency in Dutch' => [SettingName::EmergencyTextNl, "Is er gevaar, of zie je een misdrijf of iets verdachts? Bel 112.\n\n"];
        yield 'emergency in English' => [SettingName::EmergencyTextEn, "Is there danger, or do you see a crime or something suspicious? Call 112.\n\n"];
    }

    /**
     * @param non-empty-string $start
     */
    #[Test]
    #[DataProvider('texts')]
    public function it_gives_the_standard_text_in_the_language_of_the_setting(SettingName $name, string $start): void
    {
        $texts = self::getContainer()->get(StandardTexts::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(StandardTexts::class, $texts);

        $text = $texts->of($name);

        $this->assertStringStartsWith($start, $text);
        $this->assertStringEndsNotWith("\n", $text);
    }

    /**
     * The places to report something else are the contact links of the association, so the text about danger stays short.
     */
    #[Test]
    #[TestWith([SettingName::EmergencyTextNl])]
    #[TestWith([SettingName::EmergencyTextEn])]
    public function it_names_112_and_the_police_number_in_two_paragraphs_and_nothing_else(SettingName $name): void
    {
        $texts = self::getContainer()->get(StandardTexts::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(StandardTexts::class, $texts);

        $paragraphs = \explode("\n\n", $texts->of($name));

        $this->assertCount(2, $paragraphs);
        $this->assertStringEndsWith(' 112.', $paragraphs[0]);
        $this->assertStringEndsWith(' 0900-8844.', $paragraphs[1]);
    }
}
