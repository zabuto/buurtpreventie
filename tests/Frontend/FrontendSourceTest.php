<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Settings\Domain\BrandPalette;
use App\Settings\Domain\ColorTheme;
use App\Tests\Support\FrontendFiles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * What no browser in CI can show: the oldest browser the app supports is Safari 15.0, and CI has only the newest
 * WebKit. The browser tests check the syntax, this test the names of what Safari 15.0 lacks.
 */
#[Group('integration')]
final class FrontendSourceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namesSafari15Lacks(): iterable
    {
        yield 'the dialog element' => ['/<dialog\b|createElement\([\'"]dialog|showModal\(/', '<dialog open>'];
        yield 'at() on a list or text' => ['/\.at\(/', 'rounds.at(-1)'];
        yield 'findLast() and findLastIndex()' => ['/\.findLast(Index)?\(/', 'rounds.findLast(isOwn)'];
        yield 'structuredClone()' => ['/\bstructuredClone\(/', 'structuredClone(state)'];
        yield 'Object.hasOwn()' => ['/\bObject\.hasOwn\(/', 'Object.hasOwn(texts, key)'];
        yield 'a lookbehind in a regular expression' => ['/\(\?<[=!]/', '/(?<!\d)112/'];
        yield 'the selector :has()' => ['/:has\(/', '.field:has(input)'];
        yield 'the selector :focus-visible' => ['/:focus-visible\b/', 'a:focus-visible'];
        yield 'dynamic and small viewport units' => ['/\d(d|s|l)v[hw]\b/', 'height: 100dvh'];
        yield 'the attribute inert' => ['/\binert\b/', '<main inert>'];
        yield 'container queries' => ['/@container\b|\bcontainer-type\b/', '@container (width > 20rem)'];
        yield 'import maps' => ['/\bimportmap\b/', '<script type="importmap">'];
        yield 'constructed style sheets' => ['/\badoptedStyleSheets\b/', 'document.adoptedStyleSheets'];
        yield 'form-associated elements' => ['/\battachInternals\b|\bElementInternals\b|\bformAssociated\b/', 'this.attachInternals()'];
    }

    #[Test]
    #[DataProvider('namesSafari15Lacks')]
    public function the_frontend_uses_nothing_that_safari_15_lacks(string $pattern, string $example): void
    {
        $files = FrontendFiles::matching($pattern, FrontendFiles::withExtension('html', 'css', 'js'));

        $this->assertMatchesRegularExpression($pattern, $example);
        $this->assertSame([], $files);
    }

    /**
     * The settings refuse a brand colour by its contrast with these two backgrounds. On another colour, text in an
     * accepted brand colour could be too weak to read.
     */
    #[Test]
    public function the_brand_colours_are_checked_against_the_backgrounds_of_the_style_sheet(): void
    {
        $css = FrontendFiles::withExtension('css')['app.css'] ?? '';
        [$light, $dark] = \explode('@media (prefers-color-scheme: dark)', $css, limit: 2) + ['', ''];

        $this->assertSame(
            [BrandPalette::DARKEST_LIGHT_SURFACE, BrandPalette::LIGHTEST_DARK_SURFACE],
            [self::variable('page', $light), self::variable('surface', $dark)],
        );
    }

    /**
     * A choice for dark on Display counts on a light phone too, and without nesting the colours stand a second time.
     */
    #[Test]
    public function a_chosen_dark_mode_has_the_colours_of_a_dark_phone(): void
    {
        $css = FrontendFiles::withExtension('css')['app.css'] ?? '';

        $ofPhone = self::declarations(':root:not\(\[data-scheme=\'light\'\]\)', $css);
        $chosen = self::declarations('\n:root\[data-scheme=\'dark\'\]', $css);

        $this->assertNotSame([], $ofPhone);
        $this->assertSame($ofPhone, $chosen);
    }

    /**
     * The style sheet has the colours of its own until the settings of the association arrive. With others than the
     * default theme, the app would change colour on every visit.
     */
    #[Test]
    public function the_style_sheet_starts_in_the_colours_of_the_default_theme(): void
    {
        $css = FrontendFiles::withExtension('css')['app.css'] ?? '';
        \preg_match_all('/var\(--(primary|accent)-in-(light|dark), (#[0-9a-f]{6})\)/', $css, $fallbacks);

        $theme = ColorTheme::DEFAULT->palette();
        $light = [$theme->primary->hex, $theme->accent->hex];
        $dark = [$theme->primaryDark->hex, $theme->accentDark->hex];
        // Dark stands once for a dark phone and once for a choice on Display.
        $this->assertSame([...$light, ...$dark, ...$dark], $fallbacks[3]);
    }

    #[Test]
    public function the_style_sheet_nests_no_rules(): void
    {
        $nested = [];
        foreach (FrontendFiles::withExtension('css') as $file => $css) {
            if (1 !== \preg_match('/^\s*&|{[^{}@]*;\s*[^{};@]+{/m', (string) \preg_replace('#/\*.*?\*/#s', '', $css))) {
                continue;
            }

            $nested[] = $file;
        }

        $this->assertSame([], $nested);
    }

    /**
     * The Content-Security-Policy refuses inline code, so such a script or style would do nothing.
     */
    #[Test]
    public function the_pages_hold_no_inline_script_style_or_handler(): void
    {
        $inline = '/<script(?![^>]*\bsrc=)[^>]*>|<style\b|\sstyle=|\son[a-z]+=/i';

        $files = FrontendFiles::matching($inline, FrontendFiles::withExtension('html', 'js'));

        $this->assertSame([], $files);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function waysToWriteHtml(): iterable
    {
        yield 'innerHTML' => ['element.innerHTML = name'];
        yield 'outerHTML' => ['element.outerHTML = name'];
        yield 'insertAdjacentHTML()' => ["element.insertAdjacentHTML('beforeend', name)"];
        yield 'document.write()' => ['document.write(name)'];
        yield 'the directive unsafeHTML of Lit' => ['html`${unsafeHTML(name)}`'];
        yield 'the directive unsafeSVG of Lit' => ['svg`${unsafeSVG(name)}`'];
    }

    /**
     * Names, notes and reasons are typed by members. The templates of Lit show them as text; written as HTML, they
     * could change the page of every other member.
     */
    #[Test]
    #[DataProvider('waysToWriteHtml')]
    public function the_scripts_never_write_text_as_html(string $example): void
    {
        $pattern = '/\\b(inner|outer)HTML\\b|\\binsertAdjacentHTML\\b|\\bdocument\\.write(ln)?\\(|\\bunsafe(HTML|SVG)\\b/';

        $files = FrontendFiles::matching($pattern, FrontendFiles::withExtension('html', 'js'));

        $this->assertMatchesRegularExpression($pattern, $example);
        $this->assertSame([], $files);
    }

    /**
     * A log line on a phone that is lent out or shared shows whoever opens the tools what a member did.
     */
    #[Test]
    public function the_scripts_write_nothing_to_the_console(): void
    {
        $files = FrontendFiles::matching('/\bconsole\./', FrontendFiles::withExtension('js'));

        $this->assertSame([], $files);
    }

    /**
     * @return list<string> the variables that the first rule of a selector sets
     */
    private static function declarations(string $selector, string $css): array
    {
        \preg_match('/' . $selector . ' {([^}]*)}/', $css, $rule);
        \preg_match_all('/--[a-z-]+: [^;]+;/', $rule[1] ?? '', $declarations);

        return $declarations[0];
    }

    private static function variable(string $name, string $css): ?string
    {
        return 1 === \preg_match('/--' . $name . ': (#[0-9a-f]{6});/', $css, $match) ? $match[1] : null;
    }
}
