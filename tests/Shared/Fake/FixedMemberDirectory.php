<?php

declare(strict_types=1);

namespace App\Tests\Shared\Fake;

use App\Shared\Domain\EmailAddress;
use App\Shared\Domain\Language;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberIdentity;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\Role;
use Override;
use Symfony\Component\Uid\Uuid;

final readonly class FixedMemberDirectory implements MemberDirectory
{
    /**
     * @param list<MemberProfile> $profiles
     * @param list<Uuid> $openRoundSubscribers
     * @param array<string, string> $emails address by RFC 4122 member id
     * @param list<Role> $roles of every member at the moment they are read
     */
    public function __construct(
        private array $profiles = [],
        private array $openRoundSubscribers = [],
        private array $emails = [],
        private array $roles = [Role::Walker],
    ) {
    }

    /**
     * An active member with a display name and full name, sharing no phone number.
     */
    public static function activeProfile(Uuid $memberId, string $displayName = 'Jan B.'): MemberProfile
    {
        return new MemberProfile($memberId, $displayName, $displayName . ' Bakker', null, active: true);
    }

    #[Override]
    public function isActiveUntilCommit(Uuid $memberId): bool
    {
        return $this->profilesOf([$memberId])[$memberId->toRfc4122()]->active ?? false;
    }

    #[Override]
    public function openRoundSubscribers(): array
    {
        return $this->openRoundSubscribers;
    }

    #[Override]
    public function profilesOf(array $memberIds): array
    {
        $wanted = \array_map(static fn(Uuid $memberId): string => $memberId->toRfc4122(), $memberIds);
        $found = [];
        foreach ($this->profiles as $profile) {
            if (!\in_array($profile->memberId->toRfc4122(), $wanted, strict: true)) {
                continue;
            }

            $found[$profile->memberId->toRfc4122()] = $profile;
        }

        return $found;
    }

    /**
     * A known member walks and nothing more, unless the directory got other roles.
     */
    #[Override]
    public function identity(Uuid $memberId): ?MemberIdentity
    {
        $profile = $this->profilesOf([$memberId])[$memberId->toRfc4122()] ?? null;

        return null === $profile ? null : new MemberIdentity($memberId, $this->roles, $profile->active);
    }

    /**
     * The profiles carry no address, so nobody logs in through this directory.
     */
    #[Override]
    public function identityByEmail(EmailAddress $email): ?MemberIdentity
    {
        return null;
    }

    /**
     * Only a member given an address gets mail through this directory.
     */
    #[Override]
    public function emailOf(Uuid $memberId): ?EmailAddress
    {
        $address = $this->emails[$memberId->toRfc4122()] ?? null;

        return null === $address ? null : EmailAddress::fromString($address);
    }

    /**
     * No member has a language, as before the first login.
     */
    #[Override]
    public function languageOf(Uuid $memberId): ?Language
    {
        return null;
    }
}
