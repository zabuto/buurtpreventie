<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\InvalidValue;
use App\Shared\Domain\RuleViolationDetails;
use InvalidArgumentException;
use Override;

/**
 * A row under "Contact and reporting" that calls 112. The app has one button for that number, which no setting changes.
 */
final class EmergencyNumberAsContactLink extends InvalidArgumentException implements InvalidValue, RuleViolationDetails
{
    public function __construct(
        private readonly string $field,
    ) {
        parent::__construct('112 has a button of its own in the app and is no contact link.');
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
