<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Mail;

use App\Patrol\Domain\Round\WithdrawalMails;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Uid\Uuid;

final readonly class RateLimitedWithdrawalMails implements WithdrawalMails
{
    public function __construct(
        #[Autowire(service: 'limiter.withdrawal_mails')]
        private RateLimiterFactoryInterface $limiter,
    ) {
    }

    #[Override]
    public function claim(Uuid $roundId, Uuid $walkerId): bool
    {
        return $this->limiter
            ->create($roundId->toRfc4122() . '-' . $walkerId->toRfc4122())
            ->consume()
            ->isAccepted()
        ;
    }
}
