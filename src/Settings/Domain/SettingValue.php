<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\InvalidEmailAddress;
use App\Shared\Domain\InvalidPhoneNumber;
use App\Shared\Domain\PhoneNumber;

/**
 * Turns a value for one setting into the one form it is stored in, or refuses it. A setting is stored as text, so a
 * number becomes its digits, a switch `1` or `0`, a list of roles its values in alphabetical order, each once, joined by
 * commas, and the contact links JSON.
 */
final readonly class SettingValue
{
    private const array LANGUAGES = ['nl', 'en'];
    private const int MOST_DAYS_AHEAD = 7;
    /** From seven in the morning to eight in the evening, so no mail goes out at night. */
    private const int FIRST_MAIL_HOUR = 7;
    private const int LAST_MAIL_HOUR = 20;

    /**
     * @throws InvalidSetting for a value of the wrong type or outside the rule of its setting
     * @throws InvalidColor
     * @throws InvalidEmailAddress
     * @throws InvalidPhoneNumber
     *
     * @param string|int|bool|list<string>|ContactLinks $value
     */
    public static function tidy(SettingName $name, string|int|bool|array|ContactLinks $value): string
    {
        return match ($name) {
            SettingName::MinimumWalkers, SettingName::MaximumWalkers => (string) self::number($name, $value),
            SettingName::ReminderDaysAhead => self::numberBetween(1, self::MOST_DAYS_AHEAD, $name, $value),
            SettingName::OpenRoundsMailHour => self::numberBetween(self::FIRST_MAIL_HOUR, self::LAST_MAIL_HOUR, $name, $value),
            SettingName::ApiAccess, SettingName::McpAccess => self::toggle($name, $value),
            SettingName::McpRoles => RoleList::tidy($name, $value),
            SettingName::ContactLinks => self::contactLinks($name, $value),
            default => self::text($name, $value),
        };
    }

    /**
     * @param string|int|bool|list<string>|ContactLinks $value
     *
     * @throws InvalidSetting
     */
    private static function contactLinks(SettingName $name, string|int|bool|array|ContactLinks $value): string
    {
        return $value instanceof ContactLinks ? $value->toJson() : throw self::wrongType($name);
    }

    /**
     * @param string|int|bool|list<string>|ContactLinks $value
     *
     * @throws InvalidSetting
     * @throws InvalidColor
     * @throws InvalidEmailAddress
     * @throws InvalidPhoneNumber
     */
    private static function text(SettingName $name, string|int|bool|array|ContactLinks $value): string
    {
        if (!\is_string($value)) {
            throw self::wrongType($name);
        }

        $value = \trim(\str_replace("\r\n", "\n", $value));
        if ('' === $value) {
            throw new InvalidSetting($name->value, \sprintf('%s cannot be empty; null restores its default.', $name->value));
        }

        return match ($name) {
            SettingName::ColorTheme => ColorTheme::fromSetting($value)->value,
            SettingName::PrimaryColor, SettingName::AccentColor, SettingName::PrimaryDarkColor, SettingName::AccentDarkColor => Color::fromHex($value)->hex,
            SettingName::ContactEmail => EmailAddress::fromString($value)->value,
            SettingName::ContactPhone => PhoneNumber::fromString($value)->value,
            SettingName::PrivacyUrl, SettingName::AccessibilityUrl => self::webAddress($name, $value),
            SettingName::Language => self::language($value),
            SettingName::Logo, SettingName::Icon => BrandImageFile::checkedVersion($name, $value),
            default => $value,
        };
    }

    /**
     * @throws InvalidSetting
     */
    private static function webAddress(SettingName $name, string $value): string
    {
        if (!WebAddress::isSafe($value)) {
            throw new InvalidSetting($name->value, \sprintf('%s is an https address with a host and no user name.', $name->value));
        }

        return $value;
    }

    /**
     * @throws InvalidSetting
     */
    private static function language(string $value): string
    {
        if (!\in_array($value, self::LANGUAGES, strict: true)) {
            throw new InvalidSetting(SettingName::Language->value, 'The app speaks Dutch and English only.');
        }

        return $value;
    }

    /**
     * @param string|int|bool|list<string>|ContactLinks $value
     *
     * @throws InvalidSetting
     */
    private static function number(SettingName $name, string|int|bool|array|ContactLinks $value): int
    {
        return \is_int($value) ? $value : throw self::wrongType($name);
    }

    /**
     * @param string|int|bool|list<string>|ContactLinks $value
     *
     * @throws InvalidSetting
     */
    private static function numberBetween(int $lowest, int $highest, SettingName $name, string|int|bool|array|ContactLinks $value): string
    {
        $number = self::number($name, $value);
        if ($number < $lowest || $number > $highest) {
            throw new InvalidSetting($name->value, \sprintf('%s is a whole number from %d to %d.', $name->value, $lowest, $highest));
        }

        return (string) $number;
    }

    /**
     * @param string|int|bool|list<string>|ContactLinks $value
     *
     * @throws InvalidSetting
     */
    private static function toggle(SettingName $name, string|int|bool|array|ContactLinks $value): string
    {
        if (!\is_bool($value)) {
            throw self::wrongType($name);
        }

        return $value ? '1' : '0';
    }

    private static function wrongType(SettingName $name): InvalidSetting
    {
        return new InvalidSetting($name->value, \sprintf('%s does not take a value of this type.', $name->value));
    }
}
