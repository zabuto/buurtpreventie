<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetPublicConfig;

use OpenApi\Attributes as OA;

final readonly class GetPublicConfigOutput
{
    private const string TEXT = 'Plain text in parts, each in one language; an empty line starts a paragraph.';
    private const string TEXT_LANGUAGE = 'Two letters (ISO 639-1), such as nl.';

    /**
     * @param string                                                  $language      the language of the association: that of every text it writes, unless the text says otherwise
     * @param non-empty-list<array{language: string, text: string}>   $welcomeText   each part of the text with its language
     * @param non-empty-list<array{language: string, text: string}>   $emergencyText each part of the text with its language
     * @param ?string                                                 $logoUrl       the logo within 512 × 512, as a path from the root of the host; null without a logo
     * @param list<array{size: int, url: string}>                     $icons         every size of the app icon, as a path from the root of the host
     * @param array{name: ?string, email: ?string, phone: ?string}    $contact       the coordinator, for a logged-in member only
     * @param list<array{name: string, link: string, explanation: ?string}>|null $contactLinks the rows under "Contact and reporting", for a logged-in member only
     * @param ?string                                                 $version       such as `v4.0.0`, or `unknown`; for a logged-in member only
     */
    public function __construct(
        public string $associationName,
        public string $associationShortName,
        public string $primaryColor,
        public string $accentColor,
        public string $primaryDarkColor,
        public string $accentDarkColor,
        public ?string $logoUrl,
        #[OA\Property(items: new OA\Items(
            required: ['size', 'url'],
            properties: [
                new OA\Property(property: 'size', description: 'Width and height in pixels: 512, 192, 180 (Apple) or 32 (favicon).', type: 'integer'),
                new OA\Property(property: 'url', type: 'string'),
            ],
            type: 'object',
        ))]
        public array $icons,
        public string $language,
        #[OA\Property(description: self::TEXT, items: new OA\Items(
            required: ['language', 'text'],
            properties: [
                new OA\Property(property: 'language', description: self::TEXT_LANGUAGE, type: 'string'),
                new OA\Property(property: 'text', type: 'string'),
            ],
            type: 'object',
        ))]
        public array $welcomeText,
        #[OA\Property(description: self::TEXT, items: new OA\Items(
            required: ['language', 'text'],
            properties: [
                new OA\Property(property: 'language', description: self::TEXT_LANGUAGE, type: 'string'),
                new OA\Property(property: 'text', type: 'string'),
            ],
            type: 'object',
        ))]
        public array $emergencyText,
        public ?string $privacyUrl,
        public ?string $accessibilityUrl,
        public int $minimumWalkers,
        public int $maximumWalkers,
        #[OA\Property(
            description: 'Null values unless a member is logged in.',
            required: ['name', 'email', 'phone'],
            properties: [
                new OA\Property(property: 'name', type: ['string', 'null']),
                new OA\Property(property: 'email', type: ['string', 'null']),
                new OA\Property(property: 'phone', type: ['string', 'null']),
            ],
            type: 'object',
        )]
        public array $contact,
        #[OA\Property(
            description: 'Where members share or report something, in the order of the association. Null unless a member is logged in.',
            items: new OA\Items(
                required: ['name', 'link', 'explanation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string'),
                    new OA\Property(property: 'link', description: 'An https address or a phone number.', type: 'string'),
                    new OA\Property(property: 'explanation', type: ['string', 'null']),
                ],
                type: 'object',
            ),
        )]
        public ?array $contactLinks,
        #[OA\Property(description: 'Such as v4.0.0, or unknown when the build recorded none. Null unless a member is logged in.')]
        public ?string $version,
        #[OA\Property(description: 'Whether a member is logged in, by session or token. GET /me tells who.')]
        public bool $loggedIn,
    ) {
    }
}
