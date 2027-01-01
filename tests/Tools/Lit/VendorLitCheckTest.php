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
use PHPUnit\Framework\TestCase;

/**
 * `check`, `check-major` and `unseen`, which decide whether the weekly workflow opens an issue.
 */
#[Group('integration')]
final class VendorLitCheckTest extends TestCase
{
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

    /**
     * An error page or a changed API must fail the run, not read as "no newer release".
     */
    #[Test]
    #[DataProvider('unreadableAnswers')]
    public function it_fails_on_an_unreadable_answer(string $url, string $body, string $error): void
    {
        $this->vendored('3.3.1');

        $result = $this->command([...LitSources::bodies(), $url => $body])->run(['check']);

        $this->assertEquals(new CommandResult(1, '', $error), $result);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function unreadableAnswers(): iterable
    {
        yield 'tags that are no list' => [LitSources::TAGS, '{"message":"Moved"}', "GitHub returned no tag list for lit/dist.\n"];
        yield 'tags that are no JSON' => [LitSources::TAGS, '<html>', "GitHub returned no tag list for lit/dist.\n"];
        yield 'issues that are no list' => [LitSources::ISSUES, '{"message":"Not Found"}', "GitHub returned no list of issues.\n"];
        yield 'npm without times' => [LitSources::NPM, '{"name":"lit"}', "npm returned no release times for lit.\n"];
    }

    #[Test]
    public function it_reports_a_newer_release_within_the_major(): void
    {
        $this->vendored('3.3.1');

        $result = $this->command(LitSources::bodies())->run(['check']);

        $this->assertEquals(
            new CommandResult(
                1,
                "Lit 3.3.3 was released on 2026-05-14; frontend/vendor holds 3.3.1. Run php tools/vendor-lit.php 3.3.3 and open a pull request; see docs/operations.md.\n",
                '',
            ),
            $result,
        );
    }

    #[Test]
    public function it_reports_the_highest_version_by_number(): void
    {
        $this->vendored('3.3.3');
        $bodies = LitSources::bodiesWith(['3.9.0' => '2026-11-01T00:00:00Z', '3.10.0' => '2026-12-01T00:00:00Z']);

        $result = $this->command($bodies)->run(['check']);

        $this->assertStringStartsWith('Lit 3.10.0 was released on 2026-12-01;', $result->output);
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function silentChecks(): iterable
    {
        yield 'the vendored version is the newest' => ['check', []];
        yield 'a newer release has not waited 7 days' => ['check', ['3.4.0' => '2026-12-18T12:00:01Z']];
        yield 'a new major is no newer release within the major' => ['check', ['4.0.0' => '2026-06-01T00:00:00Z']];
        yield 'a new major has not waited 14 days' => ['check-major', ['4.0.0' => '2026-12-11T12:00:01Z']];
        yield 'a newer release within the major is no new major' => ['check-major', ['3.4.0' => '2026-06-01T00:00:00Z']];
    }

    /**
     * @param array<string, string> $releases
     */
    #[Test]
    #[DataProvider('silentChecks')]
    public function it_stays_silent_without_a_release_to_move_to(string $check, array $releases): void
    {
        $this->vendored('3.3.3');

        $result = $this->command(LitSources::bodiesWith($releases))->run([$check]);

        $this->assertEquals(new CommandResult(0, '', ''), $result);
    }

    #[Test]
    public function it_reports_a_new_major_that_has_waited_fourteen_days(): void
    {
        $this->vendored('3.3.3');

        $result = $this->command(LitSources::bodiesWith(['4.0.0' => '2026-12-11T12:00:00Z']))->run(['check-major']);

        $this->assertEquals(
            new CommandResult(
                1,
                "Lit 4.0.0 is a new major version, released on 2026-12-11. The frontend stays on 3.x until a pull request moves it; see docs/operations.md.\n",
                '',
            ),
            $result,
        );
    }

    #[Test]
    public function it_stays_silent_about_a_bundle_that_was_seen_a_moment_ago(): void
    {
        $this->vendored('3.3.3');
        $bodies = LitSources::bodiesWith(['3.4.0' => '2026-06-01T00:00:00Z']);
        $issues = LitSources::issues([['3.4.0', \str_repeat('b', 40), '2026-12-18T12:00:01Z']]);

        $result = $this->command([...$bodies, LitSources::ISSUES => $issues])->run(['check']);

        $this->assertEquals(new CommandResult(0, '', ''), $result);
    }

    #[Test]
    public function it_names_each_newer_release_that_was_not_seen_at_its_commit(): void
    {
        $this->vendored('3.3.3');
        $bodies = LitSources::bodiesWith([
            '3.3.2' => '2026-05-01T00:00:00Z',
            '3.4.0' => '2026-06-01T00:00:00Z',
            '3.5.0' => '2026-07-01T00:00:00Z',
            '4.0.0' => '2026-12-25T00:00:00Z',
        ]);
        $issues = LitSources::issues([['3.4.0', \str_repeat('b', 40), '2026-06-01T00:00:00Z'], ['3.5.0', \str_repeat('a', 40), '2026-07-01T00:00:00Z']]);

        $result = $this->command([...$bodies, LitSources::ISSUES => $issues])->run(['unseen']);

        $commit = \str_repeat('b', 40);
        $this->assertEquals(new CommandResult(0, "Lit 3.5.0 at {$commit}\nLit 4.0.0 at {$commit}\n", ''), $result);
    }

    /**
     * The tag goes up before the packages do, and whoever pushes a tag sets its date, so only npm tells the age.
     */
    #[Test]
    public function it_stays_silent_about_a_bundle_that_npm_has_not_published(): void
    {
        $this->vendored('3.3.3');
        $tags = \json_encode([['name' => 'v3.4.0', 'commit' => ['sha' => \str_repeat('b', 40)]]]);

        $result = $this->command([...LitSources::bodies(), LitSources::TAGS => (string) $tags])->run(['check']);

        $this->assertEquals(new CommandResult(0, '', ''), $result);
    }

    #[Test]
    public function it_fails_the_check_without_a_vendored_version(): void
    {
        $result = $this->command(LitSources::bodies())->run(['check']);

        $this->assertEquals(new CommandResult(1, '', "vendor.json names no Lit version.\n"), $result);
    }

    private function vendored(string $version): void
    {
        \file_put_contents($this->directory . '/vendor.json', \json_encode(['lit' => ['version' => $version]]));
    }

    /**
     * @param array<string, string> $bodies
     */
    private function command(array $bodies): VendorLitCommand
    {
        return new VendorLitCommand(new FixedFetcher($bodies), new VendorFolder($this->directory), new DateTimeImmutable('2026-12-25T12:00:00Z'));
    }
}
