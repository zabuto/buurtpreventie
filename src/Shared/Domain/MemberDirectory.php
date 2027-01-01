<?php

declare(strict_types=1);

namespace App\Shared\Domain;

use Symfony\Component\Uid\Uuid;

/**
 * What other modules ask about members, implemented by the Membership module, so they never reach into it.
 */
interface MemberDirectory
{
    /**
     * Whether the member is active, which stays so until the running transaction ends: a deactivation or erasure
     * waits. Call it before locking a round, the order in which those two take their locks.
     *
     * @return bool false for a deactivated, erased or unknown member
     */
    public function isActiveUntilCommit(Uuid $memberId): bool;

    /**
     * @return list<Uuid> the active walkers who want to hear about rounds that seek a buddy
     */
    public function openRoundSubscribers(): array;

    /**
     * @param list<Uuid> $memberIds
     *
     * @return array<string, MemberProfile> by RFC 4122 id; an unknown id is missing
     */
    public function profilesOf(array $memberIds): array;

    /**
     * The member as the login sees it, read afresh on every call, so a changed role or a deactivation counts on the
     * next request.
     *
     * @return MemberIdentity|null null for an unknown id
     */
    public function identity(Uuid $memberId): ?MemberIdentity;

    /**
     * The member who logs in with this address, read afresh like identity().
     *
     * @return MemberIdentity|null null when no member has the address; an erased member has none
     */
    public function identityByEmail(EmailAddress $email): ?MemberIdentity;

    /**
     * The address mail for the member goes to.
     *
     * @return EmailAddress|null null for a deactivated, erased or unknown member, who gets no mail
     */
    public function emailOf(Uuid $memberId): ?EmailAddress;

    /**
     * The language the member reads the app and its mail in.
     *
     * @return Language|null null for a member who has none, such as before the first login, and for an erased or unknown one
     */
    public function languageOf(Uuid $memberId): ?Language;
}
