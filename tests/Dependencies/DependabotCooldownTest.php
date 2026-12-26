<?php

declare(strict_types=1);

namespace App\Tests\Dependencies;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * A hijacked release is usually withdrawn within days, so Dependabot waits before it proposes a new version, and
 * automatic merging never pulls one in on its first day. The cooldown holds for every ecosystem without exceptions:
 * even a trusted project can have a hijacked maintainer account. Security updates are not subject to it.
 */
#[Group('integration')]
final class DependabotCooldownTest extends TestCase
{
    /** Minimum days per key; Dependabot supports the semver keys for Composer and npm, not for GitHub Actions or images. */
    private const array MINIMUM_DAYS = [
        'composer' => ['semver-patch-days' => 7, 'semver-minor-days' => 7, 'semver-major-days' => 14, 'default-days' => 7],
        'npm' => ['semver-patch-days' => 7, 'semver-minor-days' => 7, 'semver-major-days' => 14, 'default-days' => 7],
        'github-actions' => ['default-days' => 7],
        'docker-compose' => ['default-days' => 7],
    ];

    #[Test]
    public function every_ecosystem_waits_at_least_the_agreed_days_before_proposing_an_update(): void
    {
        $updates = $this->updates();

        $ecosystems = \array_values(\array_unique(\array_column($updates, 'ecosystem')));
        $this->assertSame(\array_keys(self::MINIMUM_DAYS), $ecosystems, 'Every Dependabot ecosystem needs a cooldown in MINIMUM_DAYS.');
        foreach ($updates as ['ecosystem' => $ecosystem, 'cooldown' => $cooldown]) {
            foreach (self::MINIMUM_DAYS[$ecosystem] ?? [] as $key => $minimum) {
                $days = $cooldown[$key] ?? null;
                $this->assertIsInt($days, \sprintf('%s lacks cooldown.%s.', $ecosystem, $key));
                $this->assertGreaterThanOrEqual($minimum, $days, \sprintf('%s waits %d days for %s; the minimum is %d.', $ecosystem, $days, $key, $minimum));
            }
        }
    }

    #[Test]
    public function no_dependency_is_exempt_from_the_cooldown(): void
    {
        $updates = $this->updates();

        foreach ($updates as ['ecosystem' => $ecosystem, 'cooldown' => $cooldown]) {
            $this->assertArrayNotHasKey('exclude', $cooldown, \sprintf('%s exempts dependencies from the cooldown.', $ecosystem));
            $this->assertArrayNotHasKey('include', $cooldown, \sprintf('%s limits the cooldown to some dependencies.', $ecosystem));
        }
    }

    /**
     * An ecosystem may have several blocks, one per directory or branch, each with a cooldown of its own.
     *
     * @return list<array{ecosystem: string, cooldown: array<mixed>}>
     */
    private function updates(): array
    {
        $config = Yaml::parseFile(__DIR__ . '/../../.github/dependabot.yml');
        $this->assertIsArray($config);
        $this->assertIsArray($config['updates'] ?? null);

        $updates = [];
        foreach ($config['updates'] as $update) {
            $this->assertIsArray($update);
            $this->assertIsString($update['package-ecosystem'] ?? null);
            $cooldown = $update['cooldown'] ?? [];
            $this->assertIsArray($cooldown);
            $updates[] = ['ecosystem' => $update['package-ecosystem'], 'cooldown' => $cooldown];
        }

        return $updates;
    }
}
