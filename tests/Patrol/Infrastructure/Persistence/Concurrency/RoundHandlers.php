<?php

declare(strict_types=1);

namespace App\Tests\Patrol\Infrastructure\Persistence\Concurrency;

use App\Patrol\UseCase\CancelRound\CancelRoundHandler;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResultHandler;
use App\Patrol\UseCase\SignUpForRound\SignUpForRoundHandler;
use App\Patrol\UseCase\WithdrawFromRound\WithdrawFromRoundHandler;
use App\Shared\Infrastructure\Security\RunAs;

/**
 * The round handlers that lock a round, as the container wires them, for the test and for the process it races.
 */
final readonly class RoundHandlers
{
    public function __construct(
        public SignUpForRoundHandler $signUp,
        public WithdrawFromRoundHandler $withdraw,
        public CancelRoundHandler $cancel,
        public ReportRoundResultHandler $report,
        public RunAs $runAs,
    ) {
    }
}
