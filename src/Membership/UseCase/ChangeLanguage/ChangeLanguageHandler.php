<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ChangeLanguage;

use App\Membership\Domain\MemberErased;
use App\Membership\Domain\MemberRepository;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Language;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

#[WriteAction(authorization: 'member.change_language', audit: 'member.language_changed')]
final readonly class ChangeLanguageHandler
{
    public function __construct(
        private MemberRepository $members,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
    ) {
    }

    /**
     * @throws AccessDenied
     * @throws MemberErased
     */
    public function __invoke(ChangeLanguage $input): void
    {
        $this->transaction->run(function () use ($input): void {
            $member = $this->members->getForUpdate(Uuid::fromString($input->memberId));
            $this->authorization->denyUnlessGranted('member.change_language', $member);

            $old = $member->language();
            $new = Language::from($input->language);
            $member->changeLanguage($new);
            $this->auditTrail->record(new AuditedAction('member.language_changed', 'member', $member->id(), [
                'language' => ['old' => $old?->value, 'new' => $new->value],
            ]));
        });
    }
}
