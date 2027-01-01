<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Identity\Infrastructure\Security\InvitationCheck;
use App\Identity\Infrastructure\Security\LoginCodeCheck;
use App\Identity\Infrastructure\Security\LoginRecorder;
use App\Identity\Infrastructure\Security\MemberUserProvider;
use App\Identity\Infrastructure\Security\PasswordCheck;
use App\Identity\UseCase\CreateApiToken\CreateApiTokenHandler;
use App\Identity\UseCase\IssueInvitation\IssueInvitationHandler;
use App\Identity\UseCase\RequestLoginCode\RequestLoginCodeHandler;
use App\Identity\UseCase\RevokeApiToken\RevokeApiTokenHandler;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokensHandler;
use App\Identity\UseCase\SetPassword\SetPasswordHandler;
use App\Membership\UseCase\ChangeMember\ChangeMemberHandler;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRolesHandler;
use App\Membership\UseCase\ChangeOwnContactDetails\ChangeOwnContactDetailsHandler;
use App\Membership\UseCase\DeactivateMember\DeactivateMemberHandler;
use App\Membership\UseCase\EraseMember\EraseMemberHandler;
use App\Membership\UseCase\ReactivateMember\ReactivateMemberHandler;
use App\Membership\UseCase\ResetMcpAllowed\ResetMcpAllowedHandler;
use App\Patrol\Domain\Round\BuddyCaller;
use App\Patrol\Domain\Round\BuddyMailDays;
use App\Patrol\Domain\Round\Reminders;
use App\Patrol\Domain\Round\RoundRepository;
use App\Patrol\Infrastructure\Persistence\DoctrineBuddyMailDays;
use App\Patrol\UseCase\AddRoundComment\AddRoundCommentHandler;
use App\Patrol\UseCase\ArchiveMeetingPoint\ArchiveMeetingPointHandler;
use App\Patrol\UseCase\ArchiveOutcome\ArchiveOutcomeHandler;
use App\Patrol\UseCase\CancelRound\CancelRoundHandler;
use App\Patrol\UseCase\ChangeMeetingPoint\ChangeMeetingPointHandler;
use App\Patrol\UseCase\ChangeOutcome\ChangeOutcomeHandler;
use App\Patrol\UseCase\ChangeRound\ChangeRoundHandler;
use App\Patrol\UseCase\CreateRound\CreateRoundHandler;
use App\Patrol\UseCase\DeleteRound\DeleteRoundHandler;
use App\Patrol\UseCase\DeleteRoundComment\DeleteRoundCommentHandler;
use App\Patrol\UseCase\DeleteRoundReport\DeleteRoundReportHandler;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeededHandler;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultHandler;
use App\Patrol\UseCase\RestoreMeetingPoint\RestoreMeetingPointHandler;
use App\Patrol\UseCase\RestoreOutcome\RestoreOutcomeHandler;
use App\Patrol\UseCase\SendReminders\SendRemindersHandler;
use App\Patrol\UseCase\SignUpForRound\SignUpForRoundHandler;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRoundHandler;
use App\Settings\Domain\SettingRepository;
use App\Settings\UseCase\ChangeBrandImage\ChangeBrandImageHandler;
use App\Settings\UseCase\ChangeSettings\ChangeSettingsHandler;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHourHandler;
use App\Settings\UseCase\GetReminderLeadTime\GetReminderLeadTimeHandler;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Deferral;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Notifier;
use App\Shared\Domain\Transaction;
use App\Shared\Infrastructure\Security\MemberUser;
use App\Shared\Infrastructure\Security\RunAs;
use App\Tests\Shared\Fake\ImmediateDeferral;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Uid\Uuid;

/**
 * The test kernel and its private services, for the test and for the process it races, which runs outside PHPUnit.
 * Abstract, so PHPUnit looks for no tests in it.
 */
abstract class RoundKernel extends KernelTestCase
{
    /** 9:00 local time, the default hour of the mail on open rounds. */
    public const string BUDDY_MAIL_AT = '2026-11-15T08:00:00+00:00';

    // @mago-expect lint:no-literal-password - a made-up password the racing process logs in with
    public const string PASSWORD = 'lantaarn-paal-42';

    public const string LOGIN_CODE = '12345678';

    /**
     * The login code request of a member that both processes know.
     */
    public static function challengeId(Uuid $member): string
    {
        return \bin2hex($member->toBinary());
    }

    /**
     * The secret of an invitation of a member that both processes know.
     */
    public static function invitationSecret(Uuid $member): string
    {
        return 'bpi_' . \hash('sha256', $member->toRfc4122());
    }

    /**
     * Acts from a browser session that began before the race: with the version of the credentials read at this moment.
     */
    public static function startSession(): void
    {
        $token = self::service(TokenStorageInterface::class)->getToken();
        $user = $token?->getUser();
        if (null === $token || !$user instanceof MemberUser) {
            throw new LogicException('Nobody acts.');
        }

        $token->setUser(self::service(MemberUserProvider::class)->loadUserByIdentifier($user->getUserIdentifier()));
    }

    public static function handlers(): RoundHandlers
    {
        // The one of the app logs a failure, which the test would never hear of.
        self::getContainer()->set(Deferral::class, new ImmediateDeferral());

        return new RoundHandlers(
            self::service(SignUpForRoundHandler::class),
            self::service(WithdrawFromRoundHandler::class),
            self::service(CancelRoundHandler::class),
            self::service(ReportRoundResultHandler::class),
            self::service(ChangeRoundHandler::class),
            self::service(DeleteRoundHandler::class),
            self::service(CreateRoundHandler::class),
            self::service(AddRoundCommentHandler::class),
            self::service(ArchiveMeetingPointHandler::class),
            self::service(DeleteRoundCommentHandler::class),
            self::service(DeleteRoundReportHandler::class),
            self::service(ArchiveOutcomeHandler::class),
            self::service(RestoreOutcomeHandler::class),
            self::service(ChangeOutcomeHandler::class),
            self::service(RestoreMeetingPointHandler::class),
            self::service(ChangeMeetingPointHandler::class),
            self::service(DeactivateMemberHandler::class),
            self::service(ReactivateMemberHandler::class),
            self::service(EraseMemberHandler::class),
            self::service(ChangeMemberRolesHandler::class),
            self::service(ChangeOwnContactDetailsHandler::class),
            self::service(ChangeSettingsHandler::class),
            self::service(ChangeBrandImageHandler::class),
            self::service(ResetMcpAllowedHandler::class),
            self::service(ChangeMemberHandler::class),
            self::service(RequestLoginCodeHandler::class),
            self::service(IssueInvitationHandler::class),
            self::service(LoginRecorder::class),
            self::service(PasswordCheck::class),
            self::service(LoginCodeCheck::class),
            self::service(InvitationCheck::class),
            self::service(SetPasswordHandler::class),
            self::service(CreateApiTokenHandler::class),
            self::service(RevokeApiTokenHandler::class),
            self::service(RevokeMemberApiTokensHandler::class),
            self::service(MemberDirectory::class),
            self::buddyMailDays(),
            self::notifyBuddyNeeded(),
            self::sendReminders(),
            self::service(SettingRepository::class),
            self::service(RunAs::class),
        );
    }

    /**
     * Built by hand: the container drops what no entry point reaches, and the mail goes out from a set hour of
     * the day on, whatever the hour at which the tests run.
     */
    private static function notifyBuddyNeeded(): NotifyBuddyNeededHandler
    {
        return new NotifyBuddyNeededHandler(
            self::service(RoundRepository::class),
            new BuddyCaller(self::service(MemberDirectory::class), self::service(Notifier::class)),
            self::buddyMailDays(),
            new GetOpenRoundsMailHourHandler(self::service(SettingRepository::class)),
            self::service(Authorization::class),
            self::service(AuditTrail::class),
            self::service(Transaction::class),
            new MockClock(self::BUDDY_MAIL_AT),
        );
    }

    /**
     * Built by hand for the same reasons, on the clock of the buddy mail.
     */
    private static function sendReminders(): SendRemindersHandler
    {
        return new SendRemindersHandler(
            self::service(RoundRepository::class),
            self::service(MemberDirectory::class),
            new Reminders(),
            self::service(Authorization::class),
            self::service(AuditTrail::class),
            self::service(Notifier::class),
            self::service(Transaction::class),
            new MockClock(self::BUDDY_MAIL_AT),
            new GetReminderLeadTimeHandler(self::service(SettingRepository::class)),
        );
    }

    private static function buddyMailDays(): BuddyMailDays
    {
        return new DoctrineBuddyMailDays(self::service(EntityManagerInterface::class)->getConnection());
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
