<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeMember;

use App\Identity\UseCase\EndOldAddressAccess\EndOldAddressAccess;
use App\Identity\UseCase\EndOldAddressAccess\EndOldAddressAccessHandler;
use App\Membership\Domain\Member;
use App\Membership\Domain\MemberDetails;
use App\Membership\Domain\MemberErased;
use App\Membership\Domain\MemberRepository;
use App\Membership\Domain\MemberSnapshot;
use App\Membership\Domain\UniqueMemberDetails;
use App\Shared\Domain\ActingMember;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\PhoneNumber;
use App\Shared\Domain\ReauthenticationRequired;
use App\Shared\Domain\RecentAuthentication;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\Unchanged;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * A new email address needs a recent login, as the login codes of the member go to it, and ends every way in from the
 * old one: its mailbox may be someone else's.
 */
#[WriteAction(authorization: 'member.change', audit: 'member.changed')]
final readonly class ChangeMemberHandler
{
    public function __construct(
        private MemberRepository $members,
        private UniqueMemberDetails $uniqueMemberDetails,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
        private EndOldAddressAccessHandler $endOldAddressAccess,
        private RecentAuthentication $recentAuthentication,
        private ActingMember $actingMember,
    ) {
    }

    /**
     * @throws MemberErased
     * @throws ReauthenticationRequired for a new email address without a recent login
     */
    public function __invoke(ChangeMember $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $this->actingMember->ensureKeepsRolesUntilCommit('member.change', Uuid::fromString($input->memberId));
            $member = $this->members->getForUpdate(Uuid::fromString($input->memberId));
            $this->authorization->denyUnlessGranted('member.change', $member);
            $details = self::details($member, $input);
            if ($details->email->value !== $member->email()?->value && !$this->recentAuthentication->isRecent()) {
                throw ReauthenticationRequired::forAction('member.change');
            }
            $this->uniqueMemberDetails->ensureAvailable($details, $member->id());

            $before = MemberSnapshot::of($member);
            $member->change($details);
            if (!$input->certified instanceof Unchanged) {
                $member->certify($input->certified);
            }

            if (!$input->mcpAllowed instanceof Unchanged) {
                $member->allowMcp($input->mcpAllowed);
            }
            $this->members->update($member);

            $changes = $before->changesTo(MemberSnapshot::of($member));
            if ([] !== $changes) {
                $this->auditTrail->record(new AuditedAction('member.changed', 'member', $member->id(), $changes));
            }
            if (\array_key_exists('email', $changes)) {
                ($this->endOldAddressAccess)(new EndOldAddressAccess($input->memberId));
            }
        });
    }

    /**
     * The current details with the fields of the input that are not left out.
     *
     * @throws MemberErased
     */
    private static function details(Member $member, ChangeMember $input): MemberDetails
    {
        $email = $member->email();
        $name = $member->name();
        $displayName = $member->displayName();
        if (null === $email || null === $name || null === $displayName) {
            throw MemberErased::forMember($member->id());
        }

        return new MemberDetails(
            $input->email instanceof Unchanged ? $email : EmailAddress::fromString($input->email),
            $input->name instanceof Unchanged ? $name : $input->name,
            $input->displayName instanceof Unchanged ? $displayName : $input->displayName,
            self::phone($member, $input->phone),
            $input->address instanceof Unchanged ? $member->address() : $input->address,
        );
    }

    private static function phone(Member $member, string|Unchanged|null $phone): ?PhoneNumber
    {
        return match (true) {
            $phone instanceof Unchanged => $member->phone(),
            null === $phone => null,
            default => PhoneNumber::fromString($phone),
        };
    }
}
