<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Identity\UseCase\IssueInvitation\IssueInvitationHandler;
use App\Identity\UseCase\RequestLoginCode\RequestLoginCodeHandler;
use App\Membership\UseCase\ChangeMember\ChangeMemberHandler;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRolesHandler;
use App\Membership\UseCase\ChangeOwnContactDetails\ChangeOwnContactDetailsHandler;
use App\Membership\UseCase\DeactivateMember\DeactivateMemberHandler;
use App\Membership\UseCase\EraseMember\EraseMemberHandler;
use App\Membership\UseCase\ResetMcpAllowed\ResetMcpAllowedHandler;
use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\BuddyMailings;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\UseCase\CancelRound\CancelRoundHandler;
use App\Patrol\UseCase\ChangeRound\ChangeRoundHandler;
use App\Patrol\UseCase\DeleteRound\DeleteRoundHandler;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeededHandler;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultHandler;
use App\Patrol\UseCase\SignUpForRound\SignUpForRoundHandler;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRoundHandler;
use App\Settings\Domain\SettingRepository;
use App\Settings\UseCase\ChangeSettings\ChangeSettingsHandler;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\RunAs;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Mime\Email;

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
            self::service(ChangeMemberHandler::class),
            self::service(RequestLoginCodeHandler::class),
            self::service(IssueInvitationHandler::class),
            self::service(MemberDirectory::class),
            self::service(BuddyMailings::class),
            self::notifyBuddyNeeded(),
            self::service(SettingRepository::class),
            self::service(RunAs::class),
        );
    }

    /**
     * Built by hand: the container drops a handler that no entry point calls.
     */
    private static function notifyBuddyNeeded(): NotifyBuddyNeededHandler
    {
        return new NotifyBuddyNeededHandler(
            self::service(RoundRepository::class),
            self::service(BuddyCaller::class),
            self::service(Authorization::class),
            self::service(AuditTrail::class),
            self::service(Transaction::class),
            self::service(ClockInterface::class),
        );
    }

    public static function firstMailedAddress(): ?string
    {
        $mail = self::getMailerMessages()[0] ?? null;

        return $mail instanceof Email ? $mail->getTo()[0]->getAddress() : null;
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
