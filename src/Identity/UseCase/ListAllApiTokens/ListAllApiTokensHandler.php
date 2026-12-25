<?php

declare(strict_types=1);

namespace App\Identity\UseCase\ListAllApiTokens;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\ApiTokenRepository;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\MemberProfile;
use App\Shared\Domain\ReadAction;
use Psr\Clock\ClockInterface;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * Lists every usable token of every member, newest first, so an admin spots one that does not belong and revokes the
 * tokens of its member.
 */
#[ReadAction]
final readonly class ListAllApiTokensHandler
{
    public function __construct(
        private ApiTokenRepository $tokens,
        private MemberDirectory $members,
        private Authorization $authorization,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws AccessDenied for anyone but an admin
     */
    public function __invoke(ListAllApiTokens $input): ListAllApiTokensOutput
    {
        $this->authorization->denyUnlessGranted('api_token.list_all');

        $tokens = $this->tokens->usableAt($this->clock->now());
        \usort($tokens, static fn(ApiToken $a, ApiToken $b): int => $b->createdAt() <=> $a->createdAt());

        $profiles = $this->members->profilesOf(\array_map(static fn(#[SensitiveParameter] ApiToken $token): Uuid => $token->memberId(), $tokens));

        return new ListAllApiTokensOutput(\array_map(
            static fn(#[SensitiveParameter] ApiToken $token): array => self::summary($token, $profiles[$token->memberId()->toRfc4122()] ?? null),
            $tokens,
        ));
    }

    /**
     * @return array{id: string, memberId: string, member: string|null, name: string, scopes: list<string>, createdAt: string, expiresAt: string, lastUsedAt: string|null}
     */
    private static function summary(#[SensitiveParameter] ApiToken $token, ?MemberProfile $member): array
    {
        return [
            'id' => $token->id()->toRfc4122(),
            'memberId' => $token->memberId()->toRfc4122(),
            'member' => $member?->displayName,
            'name' => $token->name(),
            'scopes' => $token->scopeValues(),
            'createdAt' => LocalTime::iso($token->createdAt()),
            'expiresAt' => LocalTime::iso($token->expiresAt()),
            'lastUsedAt' => LocalTime::iso($token->lastUsedAt()),
        ];
    }
}
