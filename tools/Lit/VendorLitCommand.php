<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use App\Tools\Opengrep\CommandResult;
use DateTimeImmutable;
use RuntimeException;

/**
 * `<version>` brings that bundle of Lit into the vendor folder. `check` and `check-major` fail on a release to move to,
 * so the weekly workflow opens an issue for each. `unseen` gives the title of the issue that starts the cooldown of each
 * release nobody recorded.
 */
final readonly class VendorLitCommand
{
    private const string USAGE = "Usage: vendor-lit.php <version> | check | check-major | unseen\n";
    private const int MAJOR = 3;
    private const int COOLDOWN_DAYS = 7;
    private const int MAJOR_COOLDOWN_DAYS = 14;

    private LitReleases $releases;

    public function __construct(
        private Fetcher $fetcher,
        private VendorFolder $folder,
        private DateTimeImmutable $now,
    ) {
        $this->releases = new LitReleases($fetcher, $now);
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments): CommandResult
    {
        $argument = 1 === \count($arguments) ? $arguments[0] : '';
        try {
            return match (true) {
                'check' === $argument => $this->check(),
                'check-major' === $argument => $this->checkMajor(),
                'unseen' === $argument => $this->unseen(),
                1 === \preg_match('/^\d+\.\d+\.\d+$/D', $argument) => $this->vendor($argument),
                default => new CommandResult(2, '', self::USAGE),
            };
        } catch (RuntimeException $exception) {
            return new CommandResult(1, '', $exception->getMessage() . "\n");
        }
    }

    private function vendor(string $version): CommandResult
    {
        if (self::MAJOR !== LitRelease::majorOf($version)) {
            throw new RuntimeException(\sprintf('Lit %s is outside major %d.', $version, self::MAJOR));
        }

        $release = $this->releases->all()[$version] ?? throw new RuntimeException(\sprintf('No release lit@%s on npm with a bundle in lit/dist.', $version));
        $refusal = $release->refusal(self::COOLDOWN_DAYS, $this->now);
        if (null !== $refusal) {
            throw new RuntimeException($refusal);
        }

        $bundle = LitBundle::fetch($this->fetcher, $release);
        $this->folder->store($release, $bundle);

        return new CommandResult(0, \sprintf("Lit %s is in place, SHA-256 %s.\n", $version, $bundle->hash()), '');
    }

    private function check(): CommandResult
    {
        $vendored = $this->folder->version();
        $newest = $this->releases->newest(
            static fn(LitRelease $release): bool => (
                LitRelease::majorOf($release->version) === LitRelease::majorOf($vendored)
                && $release->isNewerThan($vendored)
            ),
            self::COOLDOWN_DAYS,
        );
        if (null === $newest) {
            return new CommandResult(0, '', '');
        }

        $message = \sprintf(
            "Lit %1\$s was released on %2\$s; frontend/vendor holds %3\$s. Run php tools/vendor-lit.php %1\$s and open a pull request; see docs/operations.md.\n",
            $newest->version,
            $newest->published->format('Y-m-d'),
            $vendored,
        );

        return new CommandResult(1, $message, '');
    }

    private function checkMajor(): CommandResult
    {
        $major = LitRelease::majorOf($this->folder->version());
        $newest = $this->releases->newest(
            static fn(LitRelease $release): bool => LitRelease::majorOf($release->version) > $major,
            self::MAJOR_COOLDOWN_DAYS,
        );
        if (null === $newest) {
            return new CommandResult(0, '', '');
        }

        $message = \sprintf(
            "Lit %s is a new major version, released on %s. The frontend stays on %d.x until a pull request moves it; see docs/operations.md.\n",
            $newest->version,
            $newest->published->format('Y-m-d'),
            $major,
        );

        return new CommandResult(1, $message, '');
    }

    private function unseen(): CommandResult
    {
        $titles = \array_map(
            static fn(LitRelease $release): string => Sightings::titleFor($release) . "\n",
            $this->releases->unseenSince($this->folder->version()),
        );

        return new CommandResult(0, \implode('', $titles), '');
    }
}
