<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Doctrine;

use App\Shared\Domain\Transaction;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Override;
use Throwable;

/**
 * Runs the operation in a database transaction and flushes before the commit, so repositories only persist and the
 * transaction decides when it is written. Callbacks before the commit run after that flush: the audit chain takes its
 * lock there, and a change written later could wait for a lock while it holds that one. What they persist is flushed
 * at the end.
 *
 * A throwing operation makes Doctrine roll back and close the entity manager. The outermost run resets it for the next
 * use case in the same process (a fixture or scheduled job), and a failed nested run always fails the outermost one,
 * so after-commit callbacks wait for the outermost run only.
 */
final class DoctrineTransaction implements Transaction
{
    private int $depth = 0;

    /** @var list<callable(): void> */
    private array $beforeCommit = [];

    /** @var list<callable(): void> */
    private array $afterCommit = [];

    public function __construct(
        private readonly ManagerRegistry $registry,
    ) {
    }

    #[Override]
    public function run(callable $operation): mixed
    {
        $entityManager = $this->registry->getManager();
        \assert($entityManager instanceof EntityManagerInterface, 'The default manager of the ORM is an entity manager.');

        ++$this->depth;
        try {
            $result = $entityManager->wrapInTransaction(function () use ($operation, $entityManager): mixed {
                $result = $operation();
                if (1 === $this->depth && [] !== $this->beforeCommit) {
                    $entityManager->flush();
                    $this->runBeforeCommit();
                }

                return $result;
            });
        } catch (Throwable $exception) {
            if (1 === $this->depth) {
                $this->beforeCommit = [];
                $this->afterCommit = [];
                $this->registry->resetManager();
            }

            throw $exception;
        } finally {
            --$this->depth;
        }

        if (0 === $this->depth) {
            $this->runAfterCommit();
        }

        return $result;
    }

    #[Override]
    public function afterCommit(callable $callback): void
    {
        if (0 === $this->depth) {
            $callback();

            return;
        }

        $this->afterCommit[] = $callback;
    }

    #[Override]
    public function beforeCommit(callable $callback): void
    {
        if (0 === $this->depth) {
            throw new LogicException('A callback before the commit needs a running transaction.');
        }

        $this->beforeCommit[] = $callback;
    }

    /**
     * Takes one callback at a time, so a callback that adds another one sees it run in the same pass.
     */
    private function runBeforeCommit(): void
    {
        while ([] !== $this->beforeCommit) {
            $callback = \array_shift($this->beforeCommit);
            $callback();
        }
    }

    /**
     * Takes the list before running it: a callback that starts a run of its own runs that run's callbacks itself, so
     * nothing runs twice.
     */
    private function runAfterCommit(): void
    {
        $callbacks = $this->afterCommit;
        $this->afterCommit = [];
        foreach ($callbacks as $callback) {
            $callback();
        }
    }
}
