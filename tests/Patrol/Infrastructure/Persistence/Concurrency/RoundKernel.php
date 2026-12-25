<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRolesHandler;
use App\Membership\UseCase\ChangeOwnContactDetails\ChangeOwnContactDetailsHandler;
use App\Membership\UseCase\DeactivateMember\DeactivateMemberHandler;
use App\Membership\UseCase\EraseMember\EraseMemberHandler;
use App\Membership\UseCase\ResetMcpAllowed\ResetMcpAllowedHandler;
use App\Patrol\UseCase\CancelRound\CancelRoundHandler;
use App\Patrol\UseCase\ChangeRound\ChangeRoundHandler;
use App\Patrol\UseCase\DeleteRound\DeleteRoundHandler;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultHandler;
use App\Patrol\UseCase\SignUpForRound\SignUpForRoundHandler;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRoundHandler;
use App\Settings\UseCase\ChangeSettings\ChangeSettingsHandler;
use App\Shared\Infrastructure\Security\RunAs;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The test kernel and its private services, for the test and for the process it races, which runs outside PHPUnit.
 * Abstract, so PHPUnit looks for no tests in it.
 */
abstract class RoundKernel extends KernelTestCase
{
    public static function handlers(): RoundHandlers
    {
        return new RoundHandlers(
            self::service(SignUpForRoundHandler::class),
            self::service(WithdrawFromRoundHandler::class),
            self::service(CancelRoundHandler::class),
            self::service(ReportRoundResultHandler::class),
            self::service(ChangeRoundHandler::class),
            self::service(DeleteRoundHandler::class),
            self::service(DeactivateMemberHandler::class),
            self::service(EraseMemberHandler::class),
            self::service(ChangeMemberRolesHandler::class),
            self::service(ChangeOwnContactDetailsHandler::class),
            self::service(ChangeSettingsHandler::class),
            self::service(ResetMcpAllowedHandler::class),
            self::service(RunAs::class),
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        \assert($service instanceof $id, \sprintf('The container holds %s.', $id));

        return $service;
    }
}
