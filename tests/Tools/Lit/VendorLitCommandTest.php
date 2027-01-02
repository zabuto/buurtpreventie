<?php

declare(strict_types=1);

namespace App\Tests\Tools\Lit;

use App\Tools\Lit\VendorFolder;
use App\Tools\Lit\VendorLitCommand;
use App\Tools\Opengrep\CommandResult;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[Group('integration')]
final class VendorLitCommandTest extends TestCase
{
    private const string BUNDLE_SHA256 = '74c99235d3f856409c5c02866f20330e5270af07985ae3801342912484ec885e';
    private const string USAGE = "Usage: vendor-lit.php <version> | check | check-major | unseen\n";

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = \sys_get_temp_dir() . '/vendor-lit-' . \bin2hex(\random_bytes(8));
        \mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (['lit-core.min.js', 'vendor.json'] as $file) {
            if (!\is_file($this->directory . '/' . $file)) {
                continue;
            }

            \unlink($this->directory . '/' . $file);
        }

        \rmdir($this->directory);
    }

    #[Test]
    public function it_writes_the_bundle_with_its_origin(): void
    {
        $result = $this->command(LitSources::bodies())->run(['3.3.3']);

        $this->assertEquals(new CommandResult(0, 'Lit 3.3.3 is in place, SHA-256 ' . self::BUNDLE_SHA256 . ".\n", ''), $result);
        $this->assertStringEqualsFile($this->directory . '/lit-core.min.js', LitSources::BUNDLE);
        $this->assertJsonStringEqualsJsonFile(
            $this->directory . '/vendor.json',
            (string) \json_encode(['lit' => [
                'file' => 'lit-core.min.js',
                'version' => '3.3.3',
                'commit' => 'bd7a6bc03957d17504dedf30ae1c8bed766d3224',
                'source' => LitSources::COMMIT_FILE,
                'sha256' => self::BUNDLE_SHA256,
                'released' => '2026-05-14',
            ]]),
        );
    }

    #[Test]
    public function it_accepts_a_release_that_is_seven_days_old(): void
    {
        $result = $this->command(LitSources::bodies(), '2026-05-21T03:55:59Z')->run(['3.3.3']);

        $this->assertSame(0, $result->exitCode);
    }

    #[Test]
    public function it_refuses_a_release_younger_than_seven_days(): void
    {
        $result = $this->command(LitSources::bodies(), '2026-05-21T03:55:57Z')->run(['3.3.3']);

        $this->assertRefused("Lit 3.3.3 has not waited 7 days.\n", $result);
    }

    /**
     * The tag of a version that npm published long ago can get a new commit at any moment.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function bundlesThatHaveNotWaited(): iterable
    {
        $commit = LitSources::COMMIT;
        $other = \str_repeat('a', 40);
        $unseen = \sprintf("The weekly job has not seen Lit 3.3.3 at %s yet.\n", $commit);

        yield 'never seen' => [LitSources::issues([]), $unseen];
        yield 'seen by somebody else' => [LitSources::issues([['3.3.3', $commit, '2026-05-14T00:00:00Z']], author: 'github-actions'), $unseen];
        yield 'seen for another version' => [LitSources::issues([['3.3.1', $commit, '2026-05-14T00:00:00Z']]), $unseen];
        yield 'seen less than 7 days ago' => [LitSources::issues([['3.3.3', $commit, '2026-12-18T12:00:01Z']]), "Lit 3.3.3 has not waited 7 days.\n"];
        yield 'at another commit before' => [
            LitSources::issues([
                ['3.3.3', $commit, '2026-06-01T00:00:00Z'],
                ['3.3.3', $other,  '2026-05-14T00:00:00Z'],
            ]),
            "The tag of Lit 3.3.3 moved to another commit.\n",
        ];
    }

    #[Test]
    #[DataProvider('bundlesThatHaveNotWaited')]
    public function it_refuses_a_bundle_that_was_not_seen_for_seven_days(string $issues, string $error): void
    {
        $result = $this->command([...LitSources::bodies(), LitSources::ISSUES => $issues])->run(['3.3.3']);

        $this->assertRefused($error, $result);
    }

    #[Test]
    public function it_counts_from_the_first_time_a_bundle_was_seen(): void
    {
        $issues = LitSources::issues([
            ['3.3.3', LitSources::COMMIT, '2026-12-24T00:00:00Z'],
            ['3.3.3', LitSources::COMMIT, '2026-12-18T12:00:00Z'],
        ]);

        $result = $this->command([...LitSources::bodies(), LitSources::ISSUES => $issues])->run(['3.3.3']);

        $this->assertSame(0, $result->exitCode);
    }

    #[Test]
    public function it_refuses_a_moved_tag_that_only_a_later_page_of_the_issues_shows(): void
    {
        $newer = \array_fill(0, 99, ['9.9.9', \str_repeat('c', 40), '2026-12-01T00:00:00Z']);

        $result = $this->command([
            ...LitSources::bodies(),
            LitSources::ISSUES => LitSources::issues($newer),
            LitSources::ISSUES . '&page=2' => LitSources::issues([
                ['3.3.3', LitSources::COMMIT, '2026-06-01T00:00:00Z'],
                ['3.3.3', \str_repeat('a', 40), '2026-05-14T00:00:00Z'],
            ]),
        ])->run(['3.3.3']);

        $this->assertRefused("The tag of Lit 3.3.3 moved to another commit.\n", $result);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function versionsOutsideTheMajor(): iterable
    {
        yield 'the next major' => ['4.0.0', "Lit 4.0.0 is outside major 3.\n"];
        yield 'the previous major' => ['2.8.0', "Lit 2.8.0 is outside major 3.\n"];
        yield 'a major that starts with a 3' => ['30.0.0', "Lit 30.0.0 is outside major 3.\n"];
    }

    #[Test]
    #[DataProvider('versionsOutsideTheMajor')]
    public function it_refuses_a_version_outside_the_major(string $version, string $error): void
    {
        $result = $this->command(LitSources::bodies())->run([$version]);

        $this->assertRefused($error, $result);
    }

    /**
     * npm has 3.3.2, but the repository with the bundles never got a tag for it.
     */
    #[Test]
    #[TestWith(['3.9.9'], 'no release at all')]
    #[TestWith(['3.3.2'], 'a release without a bundle')]
    public function it_refuses_a_version_without_a_release_and_a_bundle(string $version): void
    {
        $result = $this->command(LitSources::bodies())->run([$version]);

        $this->assertRefused(\sprintf("No release lit@%s on npm with a bundle in lit/dist.\n", $version), $result);
    }

    #[Test]
    public function it_refuses_a_bundle_that_differs_between_github_and_the_cdn(): void
    {
        $bodies = [...LitSources::bodies(), LitSources::CDN_FILE => LitSources::BUNDLE . ' '];

        $result = $this->command($bodies)->run(['3.3.3']);

        $this->assertRefused("GitHub and jsDelivr serve a different lit-core.min.js for 3.3.3.\n", $result);
    }

    #[Test]
    public function it_refuses_a_bundle_of_another_version(): void
    {
        $other = '(w.litHtmlVersions??=[]).push("3.3.1");';
        $bodies = [...LitSources::bodies(), LitSources::COMMIT_FILE => $other, LitSources::CDN_FILE => $other];

        $result = $this->command($bodies)->run(['3.3.3']);

        $this->assertRefused("The bundle does not hold lit-html 3.3.3.\n", $result);
    }

    #[Test]
    public function it_writes_nothing_when_a_source_cannot_be_reached(): void
    {
        $bodies = LitSources::bodies();
        unset($bodies[LitSources::CDN_FILE]);

        $result = $this->command($bodies)->run(['3.3.3']);

        $this->assertRefused(LitSources::CDN_FILE . " could not be fetched.\n", $result);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function unknownArguments(): iterable
    {
        yield 'none' => [[]];
        yield 'a range' => [['^3.3']];
        yield 'a prerelease' => [['3.3.3-pre.1']];
        yield 'a trailing newline' => [["3.3.3\n"]];
        yield 'two versions' => [['3.3.3', '3.3.1']];
    }

    /**
     * @param list<string> $arguments
     */
    #[Test]
    #[DataProvider('unknownArguments')]
    public function it_refuses_arguments_it_does_not_know(array $arguments): void
    {
        $result = $this->command(LitSources::bodies())->run($arguments);

        $this->assertEquals(new CommandResult(2, '', self::USAGE), $result);
    }

    private function assertRefused(string $error, CommandResult $result): void
    {
        $this->assertEquals(new CommandResult(1, '', $error), $result);
        $this->assertFileDoesNotExist($this->directory . '/lit-core.min.js');
        $this->assertFileDoesNotExist($this->directory . '/vendor.json');
    }

    /**
     * @param array<string, string> $bodies
     */
    private function command(array $bodies, string $now = '2026-12-25T12:00:00Z'): VendorLitCommand
    {
        return new VendorLitCommand(new FixedFetcher($bodies), new VendorFolder($this->directory), new DateTimeImmutable($now));
    }
}
