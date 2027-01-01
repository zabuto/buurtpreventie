<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Persistence;

use App\Audit\Domain\AuditChain;
use App\Audit\Domain\AuditChainMark;
use App\Audit\Domain\ChainLink;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

/**
 * The stored heads of the chains of the audit log. The head of a chain without entries may be missing: before the first
 * login, and after sample data emptied every table.
 */
final readonly class DoctrineChainHeads
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * The head of the chain `actions` is the one lock that all writers of the log share, so it comes first.
     */
    public function lock(AuditChain $chain): ChainLink
    {
        $shared = $this->lockMark(AuditChain::Actions);

        return (AuditChain::Actions === $chain ? $shared : $this->lockMark($chain))->link();
    }

    public function of(AuditChain $chain): ChainLink
    {
        $head = $this->entityManager->find(AuditChainMark::class, $chain->value);
        if (null === $head) {
            return $chain->start();
        }

        $this->entityManager->refresh($head);

        return $head->link();
    }

    /**
     * @param string $chain the chain of an entry, whose head this transaction locked
     */
    public function move(string $chain, ChainLink $link): void
    {
        $head = $this->entityManager->find(AuditChainMark::class, $chain);
        if (null === $head) {
            throw new LogicException(\sprintf('The head of the audit chain "%s" is not locked.', $chain));
        }

        $head->moveTo($link);
    }

    /**
     * A locking read gives the committed row, also over an older copy in the entity manager: another process may have
     * moved the head since this one read it, or have made it while this transaction waited. The row inserted for a missing
     * head is locked until the commit like a read one.
     */
    private function lockMark(AuditChain $chain): AuditChainMark
    {
        $head = $this->entityManager->find(AuditChainMark::class, $chain->value, LockMode::PESSIMISTIC_WRITE);
        if (null === $head) {
            $head = AuditChainMark::startOf($chain);
            $this->entityManager->persist($head);
            $this->entityManager->flush();
        }

        return $head;
    }
}
