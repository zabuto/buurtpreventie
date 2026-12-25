<?php

declare(strict_types=1);

namespace App\Membership\Domain;

/**
 * The details of a member at one moment, to record in the audit log which of them a change touched.
 */
final readonly class MemberSnapshot
{
    /**
     * Fields recorded as changed without their values: an erasure must not leave those values in the audit log.
     */
    private const array CONTACT_DETAILS = ['email', 'name', 'phone', 'address'];

    /**
     * @param array<string, scalar|null> $details
     */
    private function __construct(
        private array $details,
    ) {
    }

    public static function of(Member $member): self
    {
        return new self([
            'email' => $member->email()?->value,
            'name' => $member->name(),
            'displayName' => $member->displayName(),
            'phone' => $member->phone()?->value,
            'address' => $member->address(),
            'certified' => $member->isCertified(),
            'mcpAllowed' => $member->isMcpAllowed(),
        ]);
    }

    /**
     * @return array<string, array{old: scalar|null, new: scalar|null}>
     */
    public function changesTo(self $after): array
    {
        $changes = [];
        foreach ($after->details as $field => $value) {
            $old = $this->details[$field] ?? null;
            if ($old === $value) {
                continue;
            }

            $changes[$field] = \in_array($field, self::CONTACT_DETAILS, strict: true)
                ? ['old' => null, 'new' => null]
                : ['old' => $old, 'new' => $value];
        }

        return $changes;
    }
}
