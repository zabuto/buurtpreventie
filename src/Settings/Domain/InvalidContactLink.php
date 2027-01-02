<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\RuleViolationDetails;
use InvalidArgumentException;
use Override;

/**
 * A row under "Contact and reporting" with a field it does not have, an empty or too long text, or a link that is no web
 * address or phone number.
 * The details name the row and the field the way a violation of the input does, so a form reads both alike.
 */
final class InvalidContactLink extends InvalidArgumentException implements InvalidValue, RuleViolationDetails
{
    public function __construct(
        private readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{field: string}
     */
    #[Override]
    public function details(): array
    {
        return ['field' => $this->field];
    }
}
