<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ExportOwnData;

use App\Audit\UseCase\ListOwnActivity\ListOwnActivity;
use App\Audit\UseCase\ListOwnActivity\ListOwnActivityHandler;
use App\Identity\UseCase\GetOwnAccount\GetOwnAccount;
use App\Identity\UseCase\GetOwnAccount\GetOwnAccountHandler;
use App\Identity\UseCase\ListApiTokens\ListApiTokens;
use App\Identity\UseCase\ListApiTokens\ListApiTokensHandler;
use App\Membership\UseCase\GetOwnProfile\GetOwnProfile;
use App\Membership\UseCase\GetOwnProfile\GetOwnProfileHandler;
use App\Patrol\UseCase\ExportOwnPatrolData\ExportOwnPatrolData;
use App\Patrol\UseCase\ExportOwnPatrolData\ExportOwnPatrolDataHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use Psr\Clock\ClockInterface;

/**
 * Gathers the own data of the member acting from every module, through their use cases, each of which reads only
 * that member's data. A request with an API token gets no list of tokens and no activity about them, as tokens are
 * managed in the browser only.
 */
#[ReadAction]
final readonly class ExportOwnDataHandler
{
    /** The newest entries the file holds, as many as the admin gets of the log in one file. */
    private const int MOST_ENTRIES = 10_000;

    private const int ENTRIES_AT_ONCE = 500;

    public function __construct(
        private GetOwnProfileHandler $profile,
        private GetOwnAccountHandler $account,
        private ExportOwnPatrolDataHandler $patrol,
        private ListApiTokensHandler $tokens,
        private ListOwnActivityHandler $activity,
        private ExecutionContext $executionContext,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws AccessDenied when nobody acts
     */
    public function __invoke(ExportOwnData $input): ExportOwnDataOutput
    {
        $profile = ($this->profile)(new GetOwnProfile());

        $activity = [];
        $next = null;
        do {
            $output = ($this->activity)(new ListOwnActivity($next, self::ENTRIES_AT_ONCE));
            foreach ($output->entries as $entry) {
                $activity[] = $entry;
            }
            $next = $output->next;
        } while (null !== $next && \count($activity) < self::MOST_ENTRIES);

        return new ExportOwnDataOutput(
            LocalTime::of($this->clock->now())->format(\DATE_ATOM),
            [
                'id' => $profile->id,
                'email' => $profile->email,
                'name' => $profile->name,
                'displayName' => $profile->displayName,
                'phone' => $profile->phone,
                'address' => $profile->address,
                'roles' => $profile->roles,
                'consentContactShare' => $profile->consentContactShare,
                'notifyOpenRounds' => $profile->notifyOpenRounds,
                'language' => $profile->language,
                'certified' => $profile->certified,
                'mcpAllowed' => $profile->mcpAllowed,
            ],
            ($this->account)(new GetOwnAccount()),
            ($this->patrol)(new ExportOwnPatrolData()),
            $this->executionContext->channel()->usesToken() ? null : ($this->tokens)(new ListApiTokens()),
            $activity,
            null === $next,
        );
    }
}
