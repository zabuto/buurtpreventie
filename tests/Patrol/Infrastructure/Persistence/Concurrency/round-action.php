<?php

declare(strict_types=1);

/**
 * Runs one action in a process of its own, as a walker or for the actions on a member as an admin, and prints the
 * outcome: "done", "accepted" for a password that is right, for an invitation the address it was mailed to, or the short name of the exception.
 * Usage: php round-action.php sign-up|cancel|report|change|delete|comment <round id> <walker id> [<outcome id>, for report]
 *        php round-action.php plan <meeting point id> <walker id>
 *        php round-action.php archive-meeting-point|restore-meeting-point|rename-meeting-point <meeting point id> <admin id>
 *        php round-action.php archive-outcome|restore-outcome|rename-outcome <outcome id> <admin id>
 *        php round-action.php delete-comment|delete-report <comment or report id> <coordinator id>
 *        php round-action.php deactivate|reactivate|demote|make-admin <member id> <admin id>
 *        php round-action.php sign-up-other|remove-other|change-other|delete-other <round id> <coordinator id> <member id>
 *        php round-action.php comment-other|report-other <round id> <coordinator id> [<outcome id>, for report-other]
 *        php round-action.php limit-walkers|reset-mcp|upload-logo <any id> <admin id>
 *        php round-action.php invite <member id> <admin id>
 *        php round-action.php move <round id> <walker id> <meeting point id>
 *        php round-action.php revoke-token <token id> <member id>
 *        php round-action.php change-phone|request-code|log-in|fail-log-in|check-password|use-code|accept-invitation|set-password|create-token|revoke-tokens <member id> <member id>
 *        php round-action.php call-buddies|send-reminders <member id> <member id>
 *        php round-action.php claim-buddy-mail-day <any id> <any id>, which prints "claimed" or "taken"
 */

use App\Identity\Infrastructure\Security\LoginMethod;
use App\Identity\UseCase\CreateApiToken\CreateApiToken;
use App\Identity\UseCase\CreateApiToken\CreateApiTokenOutput;
use App\Identity\UseCase\IssueInvitation\IssueInvitation;
use App\Identity\UseCase\RequestLoginCode\RequestLoginCode;
use App\Identity\UseCase\RevokeApiToken\RevokeApiToken;
use App\Identity\UseCase\RevokeMemberApiTokens\RevokeMemberApiTokens;
use App\Identity\UseCase\SetPassword\SetPassword;
use App\Membership\UseCase\ChangeMemberRoles\ChangeMemberRoles;
use App\Membership\UseCase\ChangeOwnContactDetails\ChangeOwnContactDetails;
use App\Membership\UseCase\DeactivateMember\DeactivateMember;
use App\Membership\UseCase\ReactivateMember\ReactivateMember;
use App\Membership\UseCase\ResetMcpAllowed\ResetMcpAllowed;
use App\Patrol\UseCase\AddRoundComment\AddRoundComment;
use App\Patrol\UseCase\ArchiveMeetingPoint\ArchiveMeetingPoint;
use App\Patrol\UseCase\ArchiveOutcome\ArchiveOutcome;
use App\Patrol\UseCase\CancelRound\CancelRound;
use App\Patrol\UseCase\ChangeMeetingPoint\ChangeMeetingPoint;
use App\Patrol\UseCase\ChangeOutcome\ChangeOutcome;
use App\Patrol\UseCase\ChangeRound\ChangeRound;
use App\Patrol\UseCase\CreateRound\CreateRound;
use App\Patrol\UseCase\DeleteRound\DeleteRound;
use App\Patrol\UseCase\DeleteRoundComment\DeleteRoundComment;
use App\Patrol\UseCase\DeleteRoundReport\DeleteRoundReport;
use App\Patrol\UseCase\NotifyBuddyNeeded\NotifyBuddyNeeded;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResult;
use App\Patrol\UseCase\RestoreMeetingPoint\RestoreMeetingPoint;
use App\Patrol\UseCase\RestoreOutcome\RestoreOutcome;
use App\Patrol\UseCase\SendReminders\SendReminders;
use App\Patrol\UseCase\SignUpForRound\SignUpForRound;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRound;
use App\Settings\UseCase\ChangeBrandImage\ChangeBrandImage;
use App\Settings\UseCase\ChangeSettings\ChangeSettings;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\LocalDay;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundKernel;
use App\Tests\Settings\Fake\TestImages;
use Symfony\Component\Uid\Uuid;

require __DIR__ . '/../../../../bootstrap.php';

$arguments = $_SERVER['argv'] ?? [];
\assert(\is_array($arguments), 'PHP passes the arguments of a script as a list.');
[1 => $action, 2 => $subjectId, 3 => $actorId] = $arguments + [1 => null, 2 => null, 3 => null];
$outcomeOrMemberId = $arguments[4] ?? '';
if (!\is_string($action) || !\is_string($subjectId) || !\is_string($actorId) || !\is_string($outcomeOrMemberId)) {
    exit('Usage: php round-action.php <action> <round or member id> <actor id> [<outcome or member id>]');
}

$handlers = RoundKernel::handlers();
$inASession = static function (callable $operation): mixed {
    RoundKernel::startSession();

    return $operation();
};
$adminActions = [
    'deactivate',
    'reactivate',
    'demote',
    'make-admin',
    'limit-walkers',
    'reset-mcp',
    'upload-logo',
    'invite',
    'archive-meeting-point',
    'restore-meeting-point',
    'rename-meeting-point',
    'archive-outcome',
    'restore-outcome',
    'rename-outcome',
];
$coordinatorActions = [
    'delete-comment',
    'delete-report',
    'sign-up-other',
    'remove-other',
    'change-other',
    'delete-other',
    'comment-other',
    'report-other',
];
$role = match (true) {
    \in_array($action, $adminActions, strict: true) => Role::Admin,
    \in_array($action, $coordinatorActions, strict: true) => Role::Coordinator,
    default => Role::Walker,
};

try {
    $result = $handlers->runAs->member(
        new Actor(Uuid::fromString($actorId), [$role]),
        Channel::Console,
        static fn(): mixed => match ($action) {
            'sign-up' => ($handlers->signUp)(new SignUpForRound($subjectId)),
            'cancel' => ($handlers->cancel)(new CancelRound($subjectId)),
            'report', 'report-other' => ($handlers->report)(new ReportRoundResult($subjectId, $outcomeOrMemberId)),
            'change' => ($handlers->change)(new ChangeRound($subjectId, startNote: 'At the entrance')),
            'move' => ($handlers->change)(new ChangeRound($subjectId, meetingPointId: $outcomeOrMemberId)),
            'delete' => ($handlers->delete)(new DeleteRound($subjectId)),
            'comment', 'comment-other' => ($handlers->comment)(new AddRoundComment($subjectId, 'Lantern broken')),
            'plan' => ($handlers->create)(new CreateRound(new DateTimeImmutable('+1 day')->format(\DATE_ATOM), meetingPointId: $subjectId)),
            'archive-meeting-point' => ($handlers->archiveMeetingPoint)(new ArchiveMeetingPoint($subjectId)),
            'restore-meeting-point' => ($handlers->restoreMeetingPoint)(new RestoreMeetingPoint($subjectId)),
            'rename-meeting-point' => ($handlers->changeMeetingPoint)(new ChangeMeetingPoint($subjectId, 'Second ' . $subjectId)),
            'archive-outcome' => ($handlers->archiveOutcome)(new ArchiveOutcome($subjectId)),
            'restore-outcome' => ($handlers->restoreOutcome)(new RestoreOutcome($subjectId)),
            'rename-outcome' => ($handlers->changeOutcome)(new ChangeOutcome($subjectId, 'Second ' . $subjectId)),
            'delete-comment' => ($handlers->deleteComment)(new DeleteRoundComment($subjectId)),
            'delete-report' => ($handlers->deleteReport)(new DeleteRoundReport($subjectId)),
            'sign-up-other' => ($handlers->signUp)(new SignUpForRound($subjectId, $outcomeOrMemberId)),
            'remove-other' => ($handlers->withdraw)(new WithdrawFromRound($subjectId, $outcomeOrMemberId)),
            'change-other' => ($handlers->change)(new ChangeRound($subjectId, startNote: 'At the entrance')),
            'delete-other' => ($handlers->delete)(new DeleteRound($subjectId)),
            'deactivate' => ($handlers->deactivate)(new DeactivateMember($subjectId)),
            'reactivate' => ($handlers->reactivate)(new ReactivateMember($subjectId)),
            'make-admin' => ($handlers->changeRoles)(new ChangeMemberRoles($subjectId, ['admin'])),
            'demote' => ($handlers->changeRoles)(new ChangeMemberRoles($subjectId, ['walker'])),
            'limit-walkers' => ($handlers->changeSettings)(new ChangeSettings(maximumWalkers: 5)),
            'reset-mcp' => ($handlers->resetMcpAllowed)(new ResetMcpAllowed()),
            'upload-logo' => ($handlers->changeBrandImage)(new ChangeBrandImage('logo', TestImages::png(40, 20))),
            'change-phone' => ($handlers->changeContactDetails)(new ChangeOwnContactDetails(phone: '06 12345678')),
            'request-code' => ($handlers->requestLoginCode)(
                new RequestLoginCode($handlers->members->emailOf(Uuid::fromString($subjectId))->value ?? ''),
            ),
            'log-in' => $handlers->logins->loggedIn(Uuid::fromString($subjectId), null, LoginMethod::Password),
            'fail-log-in' => $handlers->logins->failed(Uuid::fromString($subjectId), '192.0.2.17', LoginMethod::Password),
            'use-code' => $handlers->loginCodes->accept(RoundKernel::challengeId(Uuid::fromString($subjectId)), RoundKernel::LOGIN_CODE),
            'accept-invitation' => $handlers->invitations->accept(RoundKernel::invitationSecret(Uuid::fromString($subjectId))),
            'set-password' => $inASession(static fn() => ($handlers->newCredentials)(new SetPassword('straat-klinker-77'))),
            'create-token' => $inASession(
                static fn(): CreateApiTokenOutput => ($handlers->apiAccess)(
                    new CreateApiToken('Agenda', ['read'], new DateTimeImmutable('+30 days')->format(\DATE_ATOM)),
                ),
            ),
            'revoke-token' => ($handlers->endApiAccess)(new RevokeApiToken($subjectId)),
            'revoke-tokens' => ($handlers->endAllApiAccess)(new RevokeMemberApiTokens($subjectId)),
            'check-password' => $handlers->check->verify(
                $handlers->check->activeMember($handlers->members->emailOf(Uuid::fromString($subjectId))->value ?? '', RoundKernel::PASSWORD),
                RoundKernel::PASSWORD,
            ),
            'claim-buddy-mail-day' => $handlers->buddyMailDays->claim(LocalDay::of(new DateTimeImmutable(RoundKernel::BUDDY_MAIL_AT))),
            'call-buddies' => $handlers->runAs->system(Channel::Console, static fn() => ($handlers->notifyBuddyNeeded)(new NotifyBuddyNeeded())),
            'send-reminders' => $handlers->runAs->system(Channel::Console, static fn() => ($handlers->sendReminders)(new SendReminders())),
            'invite' => ($handlers->invite)(new IssueInvitation($subjectId)),
            default => throw new InvalidArgumentException(\sprintf('Unknown action "%s".', $action)),
        },
    );
    echo match (true) {
        'invite' === $action => 'mailed ' . RoundKernel::firstMailedAddress(),
        'check-password' === $action => true === $result ? 'accepted' : 'refused',
        \is_bool($result) => $result ? 'claimed' : 'taken',
        default => 'done',
    };
} catch (Throwable $exception) {
    echo new ReflectionClass($exception)->getShortName();
}
