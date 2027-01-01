<?php

declare(strict_types=1);

namespace App\Tests\Shared\Fake;

use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ActingMember;
use Override;
use Symfony\Component\Uid\Uuid;

final class FakeActingMember implements ActingMember
{
    /** @var list<array{string, string|null}> the action and the RFC 4122 id of the member locked along */
    public array $asked = [];

    private function __construct(
        private readonly bool $keepsRoles,
    ) {
    }

    public static function keepingTheirRoles(): self
    {
        return new self(keepsRoles: true);
    }

    public static function losingARole(): self
    {
        return new self(keepsRoles: false);
    }

    #[Override]
    public function ensureKeepsRolesUntilCommit(string $action, ?Uuid $subject = null): void
    {
        $this->asked[] = [$action, $subject?->toRfc4122()];
        if (!$this->keepsRoles) {
            throw AccessDenied::forAction($action);
        }
    }
}
