<?php

declare(strict_types=1);

namespace App\Identity\UseCase\ListApiTokens;

use App\Identity\Domain\ApiToken;
use App\Identity\Domain\ApiTokenRepository;
use App\Settings\UseCase\GetApiTokenAccess\GetApiTokenAccess;
use App\Settings\UseCase\GetApiTokenAccess\GetApiTokenAccessHandler;
use App\Shared\Domain\AccessDenied;
use App\Shared\Domain\ExecutionContext;
use App\Shared\Domain\LocalTime;
use App\Shared\Domain\ReadAction;
use SensitiveParameter;

/**
 * Lists the tokens the member acting has not revoked, newest first; an expired one stays, so the member sees why a
 * script stopped.
 */
#[ReadAction]
final readonly class ListApiTokensHandler
{
    public function __construct(
        private ApiTokenRepository $tokens,
        private ExecutionContext $executionContext,
        private GetApiTokenAccessHandler $access,
    ) {
    }

    /**
     * @throws AccessDenied when nobody acts
     */
    public function __invoke(ListApiTokens $input): ListApiTokensOutput
    {
        $memberId = $this->executionContext->actor()->memberId ?? throw AccessDenied::forAction('api_token.list');

        $tokens = \array_values(\array_filter(
            $this->tokens->ofMember($memberId),
            static fn(#[SensitiveParameter] ApiToken $token): bool => null === $token->revokedAt(),
        ));
        \usort($tokens, static fn(ApiToken $a, ApiToken $b): int => $b->createdAt() <=> $a->createdAt());

        return new ListApiTokensOutput(
            \array_map(self::summary(...), $tokens),
            ($this->access)(new GetApiTokenAccess())->allowed,
        );
    }

    /**
     * @return array{id: string, name: string, scopes: list<string>, createdAt: string, expiresAt: string, lastUsedAt: string|null}
     */
    private static function summary(#[SensitiveParameter] ApiToken $token): array
    {
        return [
            'id' => $token->id()->toRfc4122(),
            'name' => $token->name(),
            'scopes' => $token->scopeValues(),
            'createdAt' => LocalTime::iso($token->createdAt()),
            'expiresAt' => LocalTime::iso($token->expiresAt()),
            'lastUsedAt' => LocalTime::iso($token->lastUsedAt()),
        ];
    }
}
