<?php

declare(strict_types=1);

namespace App\Tests\Membership\Infrastructure;

use App\Membership\Domain\Member;
use App\Membership\Infrastructure\RepositoryActingMember;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Role;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Shared\Fake\FixedExecutionContext;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class RepositoryActingMemberTest extends TestCase
{
    private InMemoryMemberRepository $members;
    private Member $anna;

    #[Override]
    protected function setUp(): void
    {
        $this->members = new InMemoryMemberRepository();
        $this->anna = MemberFixture::stored($this->members, 'anna@example.org', 'Anna Smith', 'Anna S.', [Role::Admin, Role::Coordinator]);
    }

    /**
     * @return iterable<string, array{list<Role>}>
     */
    public static function rolesTheMemberHas(): iterable
    {
        yield 'every role' => [[Role::Admin, Role::Coordinator]];
        yield 'one of them, as on MCP' => [[Role::Coordinator]];
        yield 'none' => [[]];
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('rolesTheMemberHas')]
    #[DoesNotPerformAssertions]
    #[Test]
    public function it_lets_a_member_act_with_roles_they_have(array $roles): void
    {
        $this->actingAs(new Actor($this->anna->id(), $roles))->ensureKeepsRolesUntilCommit('round.change');
    }

    #[DoesNotPerformAssertions]
    #[Test]
    public function it_lets_the_system_act(): void
    {
        $this->actingAs(null)->ensureKeepsRolesUntilCommit('round.change', $this->anna->id());
    }

    /**
     * @return iterable<string, array{callable(Member): void}>
     */
    public static function endsOfARole(): iterable
    {
        yield 'a role taken away' => [static fn(Member $anna) => $anna->changeRoles([Role::Coordinator])];
        yield 'a deactivation' => [static fn(Member $anna) => $anna->deactivate()];
    }

    /**
     * @param callable(Member): void $end
     */
    #[DataProvider('endsOfARole')]
    #[Test]
    public function it_refuses_a_member_who_lost_a_role_they_act_with(callable $end): void
    {
        $actor = new Actor($this->anna->id(), $this->anna->roles());
        $jan = MemberFixture::stored($this->members, 'jan@example.org', 'Jan Bakker', 'Jan B.', [Role::Admin, Role::Coordinator]);

        $end($this->anna);

        $this->expectExceptionObject(AccessDenied::forAction('member.change'));
        $this->actingAs($actor)->ensureKeepsRolesUntilCommit('member.change', $jan->id());
    }

    #[Test]
    public function it_refuses_an_unknown_member(): void
    {
        $this->expectException(AccessDenied::class);

        $this->actingAs(new Actor(Uuid::v7(), []))->ensureKeepsRolesUntilCommit('member.change', $this->anna->id());
    }

    private function actingAs(?Actor $actor): RepositoryActingMember
    {
        return new RepositoryActingMember($this->members, new FixedExecutionContext($actor));
    }
}
