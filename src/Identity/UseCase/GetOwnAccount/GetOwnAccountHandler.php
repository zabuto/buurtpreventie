<?php

declare(strict_types=1);

namespace App\Identity\UseCase\GetOwnAccount;

use App\Identity\Domain\AccountRepository;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;

#[ReadAction]
final readonly class GetOwnAccountHandler
{
    public function __construct(
        private AccountRepository $accounts,
        private ExecutionContext $executionContext,
    ) {
    }

    /**
     * @throws AccessDenied when nobody acts
     */
    public function __invoke(GetOwnAccount $input): GetOwnAccountOutput
    {
        $memberId = $this->executionContext->actor()->memberId ?? throw AccessDenied::forAction('account.view_own');

        return new GetOwnAccountOutput(LocalTime::iso($this->accounts->ofMember($memberId)?->lastLoginAt()));
    }
}
