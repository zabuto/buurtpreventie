<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * The languages of the app, by their ISO 639-1 code.
 */
enum Language: string
{
    use BackedEnumValues;

    case Dutch = 'nl';
    case English = 'en';
}
