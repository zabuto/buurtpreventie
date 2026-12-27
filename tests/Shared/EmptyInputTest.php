<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Audit\UseCase\ListAuditEntries\ListAuditEntries;
use App\Patrol\UseCase\ListRoundReports\ListRoundReports;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionAttribute;
use ReflectionClass;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Constraints\Uuid;
use Symfony\Component\Validator\Validation;

/**
 * The constraints for an id, a date and a choice accept an empty string or null, which a handler cannot read: without
 * a check of its own the request ends in a 500, or an empty date reads as the current time.
 */
#[Group('integration')]
final class EmptyInputTest extends TestCase
{
    /** Query filters where empty means no filter, as a form sends a field nobody filled in. */
    private const array FILTERS = [
        [ListAuditEntries::class, 'member'],
        [ListAuditEntries::class, 'from'],
        [ListAuditEntries::class, 'to'],
        [ListRoundReports::class, 'outcome'],
    ];

    /**
     * @return iterable<string, array{class-string, string, string|list<null>, string}>
     */
    public static function fields(): iterable
    {
        foreach (self::inputs() as $input) {
            foreach (new ReflectionClass($input)->getProperties() as $property) {
                if (\in_array([$input, $property->getName()], self::FILTERS, strict: true)) {
                    continue;
                }

                foreach ($property->getAttributes(Constraint::class, ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                    $constraint = $attribute->newInstance();
                    $empty = match (true) {
                        $constraint instanceof Uuid, $constraint instanceof DateTime => '',
                        $constraint instanceof All => [null],
                        default => null,
                    };
                    if (null !== $empty) {
                        yield $input . '::$' . $property->getName() => [$input, $property->getName(), $empty, self::group($constraint)];
                    }
                }
            }
        }
    }

    /**
     * @param class-string $input
     * @param string|list<null> $empty
     */
    #[DataProvider('fields')]
    #[Test]
    public function an_id_a_date_or_a_choice_refuses_an_empty_value(string $input, string $field, string|array $empty, string $group): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();

        $violations = $validator->validatePropertyValue($input, $field, $empty, [$group]);

        $this->assertGreaterThan(0, \count($violations));
    }

    /**
     * @return list<class-string>
     */
    private static function inputs(): array
    {
        $files = \glob(\dirname(__DIR__, 2) . '/src/*/UseCase/*/*.php');
        self::assertIsArray($files);

        $inputs = [];
        foreach ($files as $file) {
            $class = 'App\\' . \str_replace('/', '\\', \substr($file, \strlen(\dirname(__DIR__, 2) . '/src/'), -4));
            if (\basename($file, '.php') === \basename(\dirname($file)) && \class_exists($class)) {
                $inputs[] = $class;
            }
        }

        return $inputs;
    }

    private static function group(Constraint $constraint): string
    {
        return $constraint->groups[0] ?? Constraint::DEFAULT_GROUP;
    }
}
