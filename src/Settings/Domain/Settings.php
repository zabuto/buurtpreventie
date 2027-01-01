<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The settings of the association as one set: stored values in one tidy form, defaults for the rest. A change is
 * checked against the whole set, as a minimum must fit the maximum already stored, and each colour the background it
 * is painted on.
 */
final readonly class Settings
{
    /**
     * @param array<string, string> $stored setting name => value, only for settings in the catalogue
     */
    private function __construct(
        private array $stored,
    ) {
    }

    /**
     * @param list<Setting> $rows the stored settings
     */
    public static function of(array $rows): self
    {
        $stored = [];
        foreach ($rows as $row) {
            $stored[$row->name()] = $row->value();
        }

        return self::fromStored($stored);
    }

    /**
     * A stored name outside the catalogue, such as one of a removed setting, counts for nothing. Colours stored without
     * a theme are custom ones.
     *
     * @param array<string, string> $stored setting name => value
     */
    public static function fromStored(array $stored): self
    {
        $known = \array_filter($stored, static fn(string $name): bool => null !== SettingName::tryFrom($name), \ARRAY_FILTER_USE_KEY);
        if (!\array_key_exists(SettingName::ColorTheme->value, $known) && [] !== self::colorsIn($known)) {
            $known[SettingName::ColorTheme->value] = ColorTheme::Custom->value;
        }

        return new self($known);
    }

    /**
     * The stored value, or the default; null where the association has not filled it in and nothing stands in.
     */
    public function value(SettingName $name): ?string
    {
        return $this->stored[$name->value] ?? $this->default($name);
    }

    /**
     * A toggle, stored as '1' or '0'.
     */
    public function isOn(SettingName $name): bool
    {
        return '1' === $this->value($name);
    }

    /**
     * A number setting, which always has a value: stored or its default.
     */
    public function number(SettingName $name): int
    {
        return (int) $this->value($name);
    }

    public function isDefault(SettingName $name): bool
    {
        return !\array_key_exists($name->value, $this->stored);
    }

    /**
     * The version of the icon that counts: the uploaded one, or the one the app draws in the primary colour.
     */
    public function iconVersion(): string
    {
        return $this->value(SettingName::Icon) ?? (string) BrandImageKind::Icon->defaultVersion($this->palette()->primary);
    }

    /**
     * @return array<string, string> setting name => value, for the settings that hold one of their own
     */
    public function stored(): array
    {
        return $this->stored;
    }

    /**
     * A colour of the association itself makes the theme custom; another theme takes the place of those colours.
     *
     * @param array<string, string|int|bool|list<string>|ContactLinks|null> $changes setting name => new value, or null for the default
     *
     * @throws InvalidSetting for a name outside the catalogue, a value its setting does not take, or a colour next to a
     *                        theme that brings its own
     * @throws InvalidStaffingDefaults when the minimum walkers exceed the maximum
     * @throws InsufficientContrast for a colour too close to its background
     */
    public function with(array $changes): self
    {
        $stored = $this->stored;
        foreach ($changes as $setting => $value) {
            $name = SettingName::tryFrom($setting) ?? throw new InvalidSetting($setting, \sprintf('There is no setting "%s".', $setting));
            if (null === $value) {
                unset($stored[$name->value]);

                continue;
            }

            $stored[$name->value] = SettingValue::toStored($name, $value);
        }

        $settings = new self(self::withOneSourceOfColors($stored, $changes));
        $settings->ensureValuesFitTogether();

        return $settings;
    }

    /**
     * @return list<SettingName> the settings whose value, stored or default, differs from the other set
     */
    public function differencesFrom(self $other): array
    {
        return \array_values(\array_filter(SettingName::cases(), fn(SettingName $name): bool => $this->value($name) !== $other->value($name)));
    }

    /**
     * @throws InvalidStaffingDefaults
     * @throws InsufficientContrast
     */
    private function ensureValuesFitTogether(): void
    {
        $this->staffing();
        $this->palette();
    }

    /**
     * @throws InvalidStaffingDefaults
     */
    public function staffing(): StaffingDefaults
    {
        return new StaffingDefaults($this->number(SettingName::MinimumWalkers), $this->number(SettingName::MaximumWalkers));
    }

    /**
     * @throws InsufficientContrast
     */
    public function palette(): BrandPalette
    {
        return new BrandPalette(
            Color::fromHex((string) $this->value(SettingName::PrimaryColor)),
            Color::fromHex((string) $this->value(SettingName::AccentColor)),
            Color::fromHex((string) $this->value(SettingName::PrimaryDarkColor)),
            Color::fromHex((string) $this->value(SettingName::AccentDarkColor)),
        );
    }

    /**
     * @param array<string, string> $stored setting name => value, with the changes in it
     * @param array<string, string|int|bool|list<string>|ContactLinks|null> $changes setting name => new value, or null for the default
     *
     * @return array<string, string> without colours of the association, unless the theme is custom
     *
     * @throws InvalidSetting
     */
    private static function withOneSourceOfColors(array $stored, array $changes): array
    {
        $theme = SettingName::ColorTheme->value;
        $newColors = self::colorsIn(\array_filter($changes, static fn(mixed $value): bool => null !== $value));
        if (!\array_key_exists($theme, $changes)) {
            return [] === $newColors ? $stored : [...$stored, $theme => ColorTheme::Custom->value];
        }

        if (ColorTheme::Custom->value === ($stored[$theme] ?? null)) {
            return $stored;
        }

        if ([] !== $newColors) {
            throw new InvalidSetting($newColors[0], 'A colour of the association goes with the theme "custom" only.');
        }

        return \array_diff_key($stored, \array_flip(self::colorsIn($stored)));
    }

    /**
     * @param array<string, mixed> $settings setting name => value
     *
     * @return list<string> the names of the colours among them
     */
    private static function colorsIn(array $settings): array
    {
        return \array_values(\array_filter(\array_keys($settings), static fn(string $name): bool => true === SettingName::tryFrom($name)?->isColor()));
    }

    private function default(SettingName $name): ?string
    {
        $palette = ColorTheme::from($this->stored[SettingName::ColorTheme->value] ?? ColorTheme::DEFAULT->value)->palette();

        return match ($name) {
            SettingName::AssociationName, SettingName::AssociationShortName => 'Buurtpreventie',
            SettingName::ColorTheme => ColorTheme::DEFAULT->value,
            SettingName::PrimaryColor => $palette->primary->hex,
            SettingName::AccentColor => $palette->accent->hex,
            SettingName::PrimaryDarkColor => $palette->primaryDark->hex,
            SettingName::AccentDarkColor => $palette->accentDark->hex,
            SettingName::MinimumWalkers => (string) StaffingDefaults::MINIMUM,
            SettingName::MaximumWalkers => (string) StaffingDefaults::MAXIMUM,
            SettingName::ReminderDaysAhead, SettingName::ApiAccess => '1',
            SettingName::OpenRoundsMailHour => '9',
            SettingName::Language => 'nl',
            SettingName::McpAccess => '0',
            SettingName::ContactLinks => ContactLinks::NONE,
            SettingName::McpRoles => 'admin,analyst,coordinator,walker',
            default => null,
        };
    }
}
