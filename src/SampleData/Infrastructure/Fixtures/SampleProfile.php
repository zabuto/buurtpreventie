<?php

declare(strict_types=1);

namespace App\SampleData\Infrastructure\Fixtures;

use App\Shared\Domain\Role;

final readonly class SampleProfile
{
    /** The address of the first admin of every set, which the load command names. */
    public const string FIRST_ADMIN_EMAIL = 'beheer@example.org';

    /**
     * @param list<Role> $roles
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $displayName,
        public string $phone,
        public array $roles = [Role::Walker],
    ) {
    }
}
