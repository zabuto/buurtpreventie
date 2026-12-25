<?php

declare(strict_types=1);

/**
 * Runs one round action as a walker in a process of its own and prints the outcome: "done" or the short name of the
 * exception. Usage: php round-action.php sign-up|cancel|report <round id> <member id> [<outcome id>]
 */

use App\Patrol\UseCase\CancelRound\CancelRound;
use App\Patrol\UseCase\ReportRoundResult\ReportRoundResult;
use App\Patrol\UseCase\SignUpForRound\SignUpForRound;
use App\Shared\Domain\Actor;
use App\Shared\Domain\Channel;
use App\Shared\Domain\Role;
use App\Tests\Patrol\Infrastructure\Persistence\Concurrency\RoundKernel;
use Symfony\Component\Uid\Uuid;

require __DIR__ . '/../../../../bootstrap.php';

$arguments = $_SERVER['argv'] ?? [];
\assert(\is_array($arguments), 'PHP passes the arguments of a script as a list.');
[1 => $action, 2 => $roundId, 3 => $memberId] = $arguments + [1 => null, 2 => null, 3 => null];
$outcomeId = $arguments[4] ?? '';
if (!\is_string($action) || !\is_string($roundId) || !\is_string($memberId) || !\is_string($outcomeId)) {
    exit('Usage: php round-action.php sign-up|cancel|report <round id> <member id> [<outcome id>]');
}

$handlers = RoundKernel::handlers();

try {
    $handlers->runAs->member(
        new Actor(Uuid::fromString($memberId), [Role::Walker]),
        Channel::Console,
        static fn() => match ($action) {
            'sign-up' => ($handlers->signUp)(new SignUpForRound($roundId)),
            'cancel' => ($handlers->cancel)(new CancelRound($roundId)),
            'report' => ($handlers->report)(new ReportRoundResult($roundId, $outcomeId)),
            default => throw new InvalidArgumentException(\sprintf('Unknown round action "%s".', $action)),
        },
    );
    echo 'done';
} catch (Throwable $exception) {
    echo new ReflectionClass($exception)->getShortName();
}
