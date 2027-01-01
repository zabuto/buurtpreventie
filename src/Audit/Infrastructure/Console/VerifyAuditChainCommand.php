<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Console;

use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChain;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainHandler;
use App\Audit\UseCase\VerifyAuditChain\VerifyAuditChainOutput;
use App\Shared\Domain\Channel;
use App\Shared\Infrastructure\Security\RunAs;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Exits with 1 when a chain breaks or an entry stands outside both, so a cron job or monitor can alert on it.
 *
 * @phpstan-import-type VerifiedChain from VerifyAuditChainOutput
 */
#[AsCommand(name: 'app:audit:verify', description: 'Checks that no entry in the audit log was changed, removed or inserted')]
final class VerifyAuditChainCommand extends Command
{
    private const array REASONS = [
        'changed_content' => 'a stored value of the entry changed',
        'missing_entry' => 'no entry holds this position',
        'inserted_or_relinked' => 'the entry was inserted, renumbered or moved',
        'head_mismatch' => 'the head does not point at the last entry',
    ];

    public function __construct(
        private readonly VerifyAuditChainHandler $handler,
        private readonly RunAs $runAs,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $report = $this->runAs->system(Channel::Console, fn(): VerifyAuditChainOutput => ($this->handler)(new VerifyAuditChain()));

        $this->show($io, 'actions', $report->actions);
        $this->show($io, 'logins', $report->logins);
        if ($report->outsideChains > 0) {
            $io->error(\sprintf('Entries in no chain of the audit log: %d. The app writes none.', $report->outsideChains));
        }

        $io->text(\sprintf(
            'Last position: actions %d, logins %d. Note both down outside this server: a chain cannot show that the newest entries were removed and the head set back.',
            $report->actions['lastPosition'],
            $report->logins['lastPosition'],
        ));

        return $report->intact ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param VerifiedChain $chain
     */
    private function show(SymfonyStyle $io, string $name, array $chain): void
    {
        $verdict = self::verdict($name, $chain);
        null === $chain['breakReason'] ? $io->success($verdict) : $io->error($verdict);

        if ($chain['erased'] > 0) {
            $io->text(\sprintf('Entries with changed fields erased with a member: %d. Their place in the chain holds.', $chain['erased']));
        }
    }

    /**
     * @param VerifiedChain $chain
     */
    private static function verdict(string $name, array $chain): string
    {
        $intact = null === $chain['intactThroughAt']
            ? 'No entry holds.'
            : \sprintf('It is intact from the first entry through entry %d (%s).', $chain['intactThrough'], $chain['intactThroughAt']);

        return match (true) {
            null !== $chain['breakReason'] => \sprintf(
                'The audit chain "%s" breaks at entry %d: %s. %s',
                $name,
                (int) $chain['breakPosition'],
                self::REASONS[$chain['breakReason']] ?? $chain['breakReason'],
                $intact,
            ),
            0 === $chain['checked'] => \sprintf('The audit chain "%s" has no entries.', $name),
            default => \sprintf('The audit chain "%s" holds. %s', $name, $intact),
        };
    }
}
