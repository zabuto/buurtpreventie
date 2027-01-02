<?php

declare(strict_types=1);

namespace App\Identity\UseCase\CreateApiToken;

use App\Identity\Domain\TokenScope;
use App\Shared\Domain\LocalTime;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateApiToken
{
    /** One line without the start of a web address or a sign that turns the reading direction, as the mail about the token quotes the name. */
    private const string PLAIN_NAME = '~^(?!.*(?:://|www\.))[^\p{Cc}\p{Zl}\p{Zp}\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]*\z~iu';

    /**
     * @param list<string> $scopes
     */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 100)]
        #[Assert\Regex(self::PLAIN_NAME, message: 'This name should be one line without a web address.', htmlPattern: '')]
        public string $name,
        #[OA\Property(items: new OA\Items(type: 'string', enum: ['read', 'write', 'admin']))]
        #[Assert\Sequentially([
            new Assert\Count(min: 1, max: 3),
            new Assert\All([new Assert\NotNull(), new Assert\Choice(callback: [TokenScope::class, 'values'])]),
        ])]
        public array $scopes,
        /** At most 365 days ahead. */
        #[Assert\NotBlank]
        #[Assert\DateTime(format: \DATE_ATOM)]
        #[Assert\Regex(LocalTime::USABLE_MOMENT, htmlPattern: '')]
        public string $expiresAt,
        /** Empty for the member acting; a request body cannot name another member. */
        #[Ignore]
        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Uuid]
        public ?string $memberId = null,
    ) {
    }
}
