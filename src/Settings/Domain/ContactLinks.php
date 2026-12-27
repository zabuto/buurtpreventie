<?php

declare(strict_types=1);

namespace App\Settings\Domain;

/**
 * The rows under "Contact and reporting", in the order the admin gave them, stored as JSON. Few enough to keep the screen
 * that also holds 112 short.
 */
final readonly class ContactLinks
{
    public const int MOST = 5;
    public const string NONE = '[]';

    /**
     * @param list<ContactLink> $links
     */
    private function __construct(
        private array $links,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @throws InvalidSetting for more rows than the screen takes
     * @throws InvalidContactLink
     * @throws EmergencyNumberAsContactLink
     */
    public static function of(array $rows): self
    {
        if (\count($rows) > self::MOST) {
            throw new InvalidSetting(SettingName::ContactLinks->value, \sprintf('There is room for %d contact links.', self::MOST));
        }

        $links = [];
        foreach ($rows as $index => $row) {
            $links[] = ContactLink::fromRow($row, \sprintf('%s[%d]', SettingName::ContactLinks->field(), $index));
        }

        return new self($links);
    }

    /**
     * @return list<array{name: string, link: string, explanation: ?string}> the rows of a stored value
     */
    public static function rowsIn(string $stored): array
    {
        /** @var list<array{name: string, link: string, explanation: ?string}> */
        return \json_decode($stored, associative: true, flags: \JSON_THROW_ON_ERROR);
    }

    public function toJson(): string
    {
        return \json_encode($this->links, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
    }
}
