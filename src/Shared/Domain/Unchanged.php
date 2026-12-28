<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use ReflectionClass;

/**
 * The default of a field that a JSON Merge Patch (RFC 7396) leaves out, which `?string` cannot tell apart from null:
 * the handler keeps the current value, where null clears it.
 */
enum Unchanged
{
    case Field;

    /**
     * The group sequence of an input: its own group, by its short name as the validator has it, for constraints without
     * a group, and the group of each public field that carries a value or null. Validation skips the fields left out.
     *
     * @return list<list<string>>
     */
    public static function validationGroups(object $input): array
    {
        $groups = [new ReflectionClass($input)->getShortName()];
        foreach (\get_object_vars($input) as $field => $value) {
            if (self::Field === $value) {
                continue;
            }

            $groups[] = (string) $field;
        }

        return [$groups];
    }
}
