<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Validation;

/**
 * The constraint for a date also accepts a moment that a handler cannot read (such as an offset of 25 hours, or +1:60)
 * or that a DATETIME column cannot hold (outside the years 1 to 9999 in UTC). Without a check of its own the request
 * ends in a 500.
 */
#[Group('integration')]
final class MomentInputTest extends TestCase
{
    private const array REFUSED = [
        '2026-11-20T22:00:00+99:00',
        '2026-11-30T22:00:00-25:00',
        '2026-11-20T22:00:00+01:60',
        '2026-11-20T22:00:00+0199',
        '2026-11-20T22:00:00+1:60',
        '2026-11-20T22:00:00+01:00:99',
        '2026-11-20T2:0:0+01:60',
        '26-11-20T22:00:00+00:60',
        '2026-11-20T22:00:00+1',
        '2026-11-20T22:00:00CET',
        '2026-11-20T22:00:00Europe/Amsterdam',
        '9999-12-31T23:00:00-05:00',
        '0000-01-01T00:00:00+05:00',
    ];

    private const array ACCEPTED = [
        '2026-11-20T22:00:00+01:00',
        '2026-11-30T22:00:00Z',
        '2026-11-30T22:00:00+0100',
        '2026-11-20T22:00:00+14:00',
        '2026-11-20T22:00:00-09:30',
        '9998-12-31T23:59:59-23:59',
        '0001-01-02T00:00:00+23:59',
    ];

    /**
     * @return iterable<string, array{class-string, string, string}>
     */
    public static function fields(): iterable
    {
        $source = \dirname(__DIR__, 2) . '/src/';
        $files = \glob($source . '*/UseCase/*/*.php');
        self::assertIsArray($files);
        foreach ($files as $file) {
            $class = 'App\\' . \str_replace('/', '\\', \substr($file, \strlen($source), -4));
            if (!\class_exists($class)) {
                continue;
            }

            foreach (new ReflectionClass($class)->getProperties() as $property) {
                foreach ($property->getAttributes(DateTime::class) as $attribute) {
                    yield $class . '::$' . $property->getName() => [
                        $class,
                        $property->getName(),
                        $attribute->newInstance()->groups[0] ?? Constraint::DEFAULT_GROUP,
                    ];
                }
            }
        }
    }

    /**
     * @param class-string $input
     */
    #[DataProvider('fields')]
    #[Test]
    public function every_moment_in_an_input_is_one_the_handler_and_the_database_can_use(string $input, string $field, string $group): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();

        $accepted = \array_filter(
            [...self::REFUSED, ...self::ACCEPTED],
            static fn(string $moment): bool => 0 === \count($validator->validatePropertyValue($input, $field, $moment, [$group])),
        );

        $this->assertSame(self::ACCEPTED, \array_values($accepted));
    }

    #[Test]
    public function every_accepted_moment_falls_in_a_year_of_four_digits(): void
    {
        foreach (self::ACCEPTED as $moment) {
            $utc = new DateTimeImmutable($moment)->setTimezone(new DateTimeZone('UTC'));

            $this->assertMatchesRegularExpression('/^\d{4}$/', $utc->format('Y'), $moment);
        }
    }
}
