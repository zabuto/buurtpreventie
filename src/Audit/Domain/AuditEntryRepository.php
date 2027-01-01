<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use Symfony\Component\Uid\Uuid;

/**
 * Entries are only added, through the AuditTrail, each as the next link of the chain; the one change allowed is wiping
 * what an erased member leaves behind, which does not break the chain.
 */
interface AuditEntryRepository
{
    /**
     * @param EntryCursor|null $before the last entry of the page before, null for the first page
     * @param string|null $exceptSubjectType leaves out every entry about this type of subject
     *
     * @return list<AuditEntry> the entries of actions the member took, newest first
     */
    public function byActor(Uuid $memberId, ?EntryCursor $before, int $limit, ?string $exceptSubjectType = null): array;

    /**
     * @return list<AuditEntry> the entries about one subject, such as a round, oldest first
     */
    public function bySubject(string $subjectType, Uuid $subjectId): array;

    /**
     * @return list<AuditEntry> the entries that match the filter, newest first
     */
    public function matching(AuditFilter $filter, int $offset, int $limit): array;

    /**
     * The next batch of the entries that match the filter, newest first. It continues at an entry instead of an offset,
     * so an entry recorded between two batches never makes one come twice.
     *
     * @param AuditEntry|null $last the last entry of the batch before, null for the first batch
     *
     * @return list<AuditEntry>
     */
    public function matchingOlderThan(?AuditEntry $last, AuditFilter $filter, int $limit): array;

    public function countMatching(AuditFilter $filter): int;

    /**
     * Wipes the name of the member from every entry the member made; the id stays, so the actions stay attributed
     * to one "removed member". Called after lockHead(), so it never waits for a transaction that adds an entry.
     */
    public function eraseActorName(Uuid $memberId): void;

    /**
     * Wipes the changed fields of every entry about the member or a token of theirs, which name them; the hash of the
     * fields stays, so the chain holds. Called after lockHead(), as eraseActorName() is.
     */
    public function eraseChangesAbout(Uuid $memberId): void;

    /**
     * Whether the log has erased the member, as last committed. Called after lockHead(): an erasure holds that lock until
     * its own commit, so the answer stays true until this transaction ends.
     */
    public function isErased(Uuid $memberId): bool;

    /**
     * Locks the head of the chain until the commit, so no other transaction links to the same entry, and returns it.
     * Called inside a transaction, as its last step.
     *
     * The head of the chain `actions` is locked first, whichever chain the caller writes: one lock for the whole log, so
     * writers of different chains never wait for each other in a circle, and an erasure sees every entry.
     */
    public function lockHead(AuditChain $chain): ChainLink;

    /**
     * Stores an entry that is linked after the locked head of its chain and makes it the head.
     */
    public function append(AuditEntry $entry): void;

    public function head(AuditChain $chain): ChainLink;

    /**
     * @return list<AuditEntry> at most $limit entries of the chain with a position above $position, in the order of
     *                          their position
     */
    public function chainAfter(AuditChain $chain, int $position, int $limit): array;

    /**
     * The lowest position below 1 that holds an entry, where the chain has no place; null when there is none.
     */
    public function firstBeforeStart(AuditChain $chain): ?int;

    /**
     * The entries in a chain the app does not know. It writes none, and no check of a chain reads them.
     */
    public function countOutsideChains(): int;
}
