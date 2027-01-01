<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * How a member logs in. The email address lives on the member, so the account holds only what proves who logs in.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'account_member', columns: ['member_id'])]
final class Account
{
    /** Not readonly, and neither is the member id: locking the account refreshes it, and Doctrine refuses to refresh a readonly object value. */
    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $passwordHash = null;

    #[ORM\Column(type: 'utc_datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $lastLoginAt = null;

    /** Signed into every "stay logged in" cookie and compared with every session, so a new moment ends them all. */
    #[ORM\Column(type: 'utc_datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $credentialsChangedAt = null;

    private function __construct(
        #[ORM\Column(type: 'uuid')]
        private Uuid $memberId,
    ) {
        $this->id = Uuid::v7();
    }

    public static function open(Uuid $memberId): self
    {
        return new self($memberId);
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function memberId(): Uuid
    {
        return $this->memberId;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function lastLoginAt(): ?DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function recordLogin(DateTimeImmutable $now): void
    {
        $this->lastLoginAt = $now;
    }

    public function credentialsChangedAt(): ?DateTimeImmutable
    {
        return $this->credentialsChangedAt;
    }

    /**
     * What a session and a "stay logged in" cookie carry: they end once the account has another version.
     */
    public function credentialsVersion(): string
    {
        return $this->credentialsChangedAt?->format('U.u') ?? '';
    }

    public function changePassword(string $passwordHash, DateTimeImmutable $now): void
    {
        $this->passwordHash = $passwordHash;
        $this->endRememberedLogins($now);
    }

    /**
     * Ends every session and "stay logged in" cookie; the password stays. The moment keeps whole seconds, as its column
     * does: the session that set a password compares it with the one the next request reads. A second change within one
     * second moves it on by a second, as an equal version would leave the logins in between in place.
     */
    public function endRememberedLogins(DateTimeImmutable $now): void
    {
        $moment = $now->setMicrosecond(0);
        $this->credentialsChangedAt =
            null !== $this->credentialsChangedAt && $moment <= $this->credentialsChangedAt
                ? $this->credentialsChangedAt->modify('+1 second')
                : $moment;
    }

    /**
     * Ends every session and "stay logged in" cookie and removes the password, so only a login code opens the account.
     */
    public function endAccess(DateTimeImmutable $now): void
    {
        $this->passwordHash = null;
        $this->endRememberedLogins($now);
    }

    /**
     * The same password in a hash with a newer algorithm or cost; devices that stay logged in keep working.
     */
    public function renewPasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }
}
