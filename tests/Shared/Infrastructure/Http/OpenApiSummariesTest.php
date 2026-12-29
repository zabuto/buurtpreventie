<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Tests\Support\OpenApiNodes;
use OpenApi\Annotations\Operation;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionAttribute;
use ReflectionMethod;
use Symfony\Component\Finder\Finder;

/**
 * The summary is what a reader of the API description sees first: one sentence on what the operation does.
 */
#[Group('integration')]
final class OpenApiSummariesTest extends TestCase
{
    /** The routes the firewall answers; nelmio_api_doc.yaml describes them, as they have no controller. */
    private const string FIREWALL_ROUTES = '#^/paths//api/v1/auth/(login|login-code/verify|invitation|confirm|logout)/#';

    #[Test]
    public function every_operation_has_a_summary_of_one_sentence(): void
    {
        $summaries = self::summaries();

        $refused = \array_filter($summaries, static fn(string $summary): bool => 1 !== \preg_match('/^[A-Z](?:[^.\n]|\.(?! )){1,119}\.$/D', $summary));

        $this->assertNotSame([], $summaries);
        $this->assertSame([], $refused);
    }

    /**
     * Without an attribute that gives one, or with an attribute for another method than the route has, the summary is the
     * docblock of the controller, which is written for developers.
     */
    #[Test]
    public function every_summary_of_a_controller_comes_from_its_attribute(): void
    {
        $fromControllers = \array_filter(
            self::summaries(),
            static fn(string $operation): bool => 1 !== \preg_match(self::FIREWALL_ROUTES, $operation),
            \ARRAY_FILTER_USE_KEY,
        );

        $elsewhere = \array_diff($fromControllers, self::summariesInAttributes());

        $this->assertSame([], $elsewhere);
    }

    /**
     * @return array<string, string> path of the operation in the description => summary, empty without one
     */
    private static function summaries(): array
    {
        $summaries = [];
        foreach (OpenApiNodes::all() as $path => $node) {
            if (1 !== \preg_match('#^/paths/.+/(get|post|put|patch|delete)$#', $path)) {
                continue;
            }

            $summary = $node['summary'] ?? null;
            $summaries[$path] = \is_string($summary) ? $summary : '';
        }

        return $summaries;
    }

    /**
     * @return list<string>
     */
    private static function summariesInAttributes(): array
    {
        $src = \dirname(__DIR__, 4) . '/src';
        $summaries = [];
        foreach (Finder::create()->files()->in($src)->path('UseCase')->name('*Controller.php') as $file) {
            /** @var class-string $controller */
            $controller = 'App\\' . \strtr(\substr($file->getRelativePathname(), 0, -4), '/', '\\');
            foreach (new ReflectionMethod($controller, '__invoke')->getAttributes(Operation::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                $summaries[] = $attribute->newInstance()->summary;
            }
        }

        return $summaries;
    }
}
