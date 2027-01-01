<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase;

use App\Shared\Domain\WriteAction;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The log keeps a login 90 days and any other action 24 months, and an action that passes no kind counts as the latter.
 * A new action of this module belongs in one of the two lists; the it_records_ test of its handler proves the kind it
 * passes. LoginRecorder records the other two logins, `account.logged_in` and `account.login_failed`.
 */
#[Group('integration')]
final class AuditedActionKindTest extends TestCase
{
    private const array LOGINS = ['account.login_code_requested'];

    private const array ACTIONS = [
        'account.erased',
        'account.invitation_issued',
        'account.mailed_logins_ended',
        'account.old_address_access_ended',
        'account.password_changed',
        'account.remembered_logins_ended',
        'api_token.created',
        'api_token.revoked',
    ];

    #[Test]
    public function every_action_a_handler_of_identity_records_is_listed_as_a_login_or_as_another_action(): void
    {
        $listed = [...self::LOGINS, ...self::ACTIONS];
        \sort($listed);

        $this->assertSame($listed, self::recordedActions());
    }

    /**
     * @return list<string>
     */
    private static function recordedActions(): array
    {
        $files = \glob(\dirname(__DIR__, 3) . '/src/Identity/UseCase/*/*Handler.php');
        $actions = [];
        foreach (false === $files ? [] : $files as $file) {
            $name = \basename($file, '.php');
            $class = \sprintf('App\Identity\UseCase\%s\%s', \basename(\dirname($file)), $name);
            \assert(\class_exists($class), 'Every handler stands in the folder of its use case.');
            foreach (new ReflectionClass($class)->getAttributes(WriteAction::class) as $attribute) {
                $actions[] = $attribute->newInstance()->audit;
            }
        }
        $actions = \array_values(\array_unique($actions));
        \sort($actions);

        return $actions;
    }
}
