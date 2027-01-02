<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Identity\Domain\TokenScope;
use App\Patrol\Domain\Catalogue\OutcomeKind;
use App\Patrol\Domain\Round\Daypart;
use App\Patrol\Domain\Round\RoundStatus;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Support\OpenApiNodes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The committed description accepts what the app sends and takes, so a client that validates against it works.
 */
#[Group('integration')]
final class OpenApiSchemasTest extends TestCase
{
    /**
     * An integer is a number too, and oneOf accepts a value only when exactly one option does.
     */
    #[Test]
    public function no_choice_of_types_holds_both_number_and_integer(): void
    {
        $ambiguous = \array_filter(
            OpenApiNodes::all(),
            static fn(array $node): bool => \array_key_exists('oneOf', $node) && [] === \array_diff(['number', 'integer'], OpenApiNodes::types($node)),
        );

        $this->assertSame([], \array_keys($ambiguous));
    }

    #[Test]
    public function every_list_of_values_of_a_field_that_can_be_null_holds_null(): void
    {
        $refusing = \array_filter(OpenApiNodes::all(), static function (array $node): bool {
            $values = $node['enum'] ?? null;

            return \is_array($values) && \in_array('null', OpenApiNodes::types($node), strict: true) && !\in_array(null, $values, strict: true);
        });

        $this->assertSame([], \array_keys($refusing));
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function listsOfChoices(): iterable
    {
        yield 'scopes of a new API token' => ['CreateApiToken', 'scopes', TokenScope::values()];
        yield 'roles of a new member' => ['AddMember', 'roles', Role::values()];
        yield 'roles of a member' => ['ChangeMemberRoles', 'roles', Role::values()];
        yield 'roles on MCP' => ['ChangeSettings', 'mcpRoles', Role::values()];
    }

    /**
     * @param list<string> $values
     */
    #[DataProvider('listsOfChoices')]
    #[Test]
    public function a_list_of_choices_names_every_value_it_takes(string $schema, string $field, array $values): void
    {
        $items = OpenApiNodes::all()['/components/schemas/' . $schema . '/properties/' . $field . '/items'] ?? [];

        $this->assertEqualsCanonicalizing($values, $items['enum'] ?? null);
    }

    /**
     * A client cannot tell what an object without fields holds. A map, such as the changes of an entry, has free names
     * and describes the value under each.
     */
    #[Test]
    public function every_object_in_an_answer_names_its_fields(): void
    {
        $nodes = OpenApiNodes::all();
        $unnamed = [];
        foreach ($nodes as $path => $node) {
            $isInAnswer = 1 === \preg_match('#^/components/schemas/\w+Output/(?!.*/additionalProperties)#', $path);
            $hasFields = \array_key_exists($path . '/properties', $nodes) || \array_key_exists($path . '/additionalProperties/properties', $nodes);
            if ($isInAnswer && !$hasFields && \in_array('object', OpenApiNodes::types($node), strict: true)) {
                $unnamed[] = $path;
            }
        }

        $this->assertSame([], $unnamed);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function fieldsOfFixedValues(): iterable
    {
        yield 'daypart' => ['daypart', \array_column(Daypart::cases(), 'value')];
        yield 'kind of an outcome in a list' => ['outcomeKind', \array_column(OutcomeKind::cases(), 'value')];
        yield 'kind of an outcome' => ['kind', \array_column(OutcomeKind::cases(), 'value')];
        yield 'channel' => ['channel', \array_column(Channel::cases(), 'value')];
        yield 'status of a round' => ['status', \array_column(RoundStatus::cases(), 'value')];
    }

    /**
     * @param list<string> $values
     */
    #[DataProvider('fieldsOfFixedValues')]
    #[Test]
    public function a_list_in_an_answer_names_every_value_of_a_field_of_fixed_values(string $field, array $values): void
    {
        $fields = \array_filter(
            OpenApiNodes::all(),
            static fn(string $path): bool => 1 === \preg_match('#^/components/schemas/\w+Output/.+/items/properties/' . $field . '$#', $path),
            \ARRAY_FILTER_USE_KEY,
        );

        $this->assertNotSame([], $fields);
        foreach ($fields as $path => $node) {
            $this->assertEqualsCanonicalizing($values, \array_filter((array) ($node['enum'] ?? []), \is_string(...)), $path);
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedIds(): iterable
    {
        yield 'comment on a round' => ['AddRoundComment', 'roundId'];
        yield 'cancellation' => ['CancelRound', 'roundId'];
        yield 'change to a round' => ['ChangeRound', 'roundId'];
        yield 'report' => ['ReportRoundResult', 'roundId'];
        yield 'meeting point' => ['ChangeMeetingPoint', 'meetingPointId'];
        yield 'outcome' => ['ChangeOutcome', 'outcomeId'];
        yield 'member' => ['ChangeMember', 'memberId'];
        yield 'roles' => ['ChangeMemberRoles', 'memberId'];
        yield 'own password' => ['SetPassword', 'memberId'];
        yield 'own API token' => ['CreateApiToken', 'memberId'];
        yield 'own contact details' => ['ChangeOwnContactDetails', 'memberId'];
    }

    /**
     * The path names the round, member or item, and a member acts for themselves: an id in the body is refused.
     */
    #[DataProvider('refusedIds')]
    #[Test]
    public function a_request_body_asks_for_no_id_the_server_refuses(string $schema, string $id): void
    {
        $properties = OpenApiNodes::all()['/components/schemas/' . $schema . '/properties'] ?? [];

        $this->assertNotSame([], $properties);
        $this->assertArrayNotHasKey($id, $properties);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function refusalsOutsideTheRule(): iterable
    {
        yield 'too many requests for a login code' => ['/api/v1/auth/login-code', 429];
        yield 'a new round at an unknown meeting point' => ['/api/v1/rounds', 404];
    }

    #[DataProvider('refusalsOutsideTheRule')]
    #[Test]
    public function it_names_a_refusal_the_path_does_not_show(string $path, int $status): void
    {
        $responses = OpenApiNodes::all()['/paths/' . $path . '/post/responses'] ?? [];

        $this->assertArrayHasKey($status, $responses);
    }
}
