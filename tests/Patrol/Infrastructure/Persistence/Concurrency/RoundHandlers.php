<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Identity\Infrastructure\Security\InvitationCheck;
use App\Identity\Infrastructure\Security\LoginCodeCheck;
use App\Identity\Infrastructure\Security\LoginRecorder;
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
use App\Patrol\Domain\Round\BuddyMailDays;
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
use App\Shared\Domain\MemberDirectory;
use App\Shared\Infrastructure\Security\RunAs;

/**
 * The handlers that lock a round, a member or the settings, as the container wires them, for the test and for the
 * process it races.
 */
final readonly class RoundHandlers
{
    public function __construct(
        public SignUpForRoundHandler $signUp,
        public WithdrawFromRoundHandler $withdraw,
        public CancelRoundHandler $cancel,
        public ReportRoundResultHandler $report,
        public ChangeRoundHandler $change,
        public DeleteRoundHandler $delete,
        public CreateRoundHandler $create,
        public AddRoundCommentHandler $comment,
        public ArchiveMeetingPointHandler $archiveMeetingPoint,
        public DeleteRoundCommentHandler $deleteComment,
        public DeleteRoundReportHandler $deleteReport,
        public ArchiveOutcomeHandler $archiveOutcome,
        public RestoreOutcomeHandler $restoreOutcome,
        public ChangeOutcomeHandler $changeOutcome,
        public RestoreMeetingPointHandler $restoreMeetingPoint,
        public ChangeMeetingPointHandler $changeMeetingPoint,
        public DeactivateMemberHandler $deactivate,
        public ReactivateMemberHandler $reactivate,
        public EraseMemberHandler $erase,
        public ChangeMemberRolesHandler $changeRoles,
        public ChangeOwnContactDetailsHandler $changeContactDetails,
        public ChangeSettingsHandler $changeSettings,
        public ChangeBrandImageHandler $changeBrandImage,
        public ResetMcpAllowedHandler $resetMcpAllowed,
        public ChangeMemberHandler $changeMember,
        public RequestLoginCodeHandler $requestLoginCode,
        public IssueInvitationHandler $invite,
        public LoginRecorder $logins,
        public PasswordCheck $check,
        public LoginCodeCheck $loginCodes,
        public InvitationCheck $invitations,
        // Mago takes the names $setPassword and $createApiToken for secrets.
        public SetPasswordHandler $newCredentials,
        public CreateApiTokenHandler $apiAccess,
        public RevokeApiTokenHandler $endApiAccess,
        public RevokeMemberApiTokensHandler $endAllApiAccess,
        public MemberDirectory $members,
        public BuddyMailDays $buddyMailDays,
        public NotifyBuddyNeededHandler $notifyBuddyNeeded,
        public SendRemindersHandler $sendReminders,
        public SettingRepository $settings,
        public RunAs $runAs,
    ) {
    }
}
