<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

/**
 * Without a title the client gets the bare code as one. RuleViolationCoverageTest does the same for the domain rules.
 */
#[Group('integration')]
final class ProblemTitlesTest extends TestCase
{
    /**
     * The codes the app answers with outside the rules of the domain: of a status, a failure of its own or a login.
     *
     * @return iterable<string, array{string}>
     */
    public static function otherCodes(): iterable
    {
        $source = '';
        foreach (Finder::create()
            ->files()
            ->in(\dirname(__DIR__, 4) . '/src')
            ->name('*.php') as $file) {
            $source .= $file->getContents();
        }

        $patterns = [
            '/^\s+\d{3} => \'([a-z_]+)\',$/m',
            '/function problemCode\(\): string\s+\{\s+return \'([a-z_]+)\';/',
            '/problems->create\([\w:]+, \'([a-z_]+)\'/',
            '/problem: \'([a-z_]+)\'/',
            '/HTTP_CODES\[\$status\] \?\? \'([a-z_]+)\'/',
        ];
        $codes = [];
        foreach ($patterns as $pattern) {
            \preg_match_all($pattern, $source, $matches);
            self::assertNotSame([], $matches[1], $pattern . ' finds no code.');
            $codes = [...$codes, ...$matches[1]];
        }

        foreach (\array_unique($codes) as $code) {
            yield $code => [$code];
        }
    }

    #[DataProvider('otherCodes')]
    #[Test]
    public function every_other_problem_code_has_a_title_in_each_language(string $code): void
    {
        $this->assertSame([true, true], [self::hasTitle($code, 'nl'), self::hasTitle($code, 'en')]);
    }

    private static function hasTitle(string $code, string $locale): bool
    {
        $titles = Yaml::parseFile(\dirname(__DIR__, 4) . '/translations/problems.' . $locale . '.yaml');

        return \is_array($titles) && \array_key_exists($code, $titles);
    }
}
