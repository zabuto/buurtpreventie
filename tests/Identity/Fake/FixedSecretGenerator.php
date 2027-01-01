<?php

declare(strict_types=1);

namespace App\Tests\Identity\Fake;

use App\Identity\Domain\SecretGenerator;
use Override;
use SensitiveParameter;

final readonly class FixedSecretGenerator implements SecretGenerator
{
    public function __construct(
        // @mago-expect lint:no-literal-password - a made-up secret the tests compare with
        #[SensitiveParameter]
        private string $secret = 'bpt_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef',
        // @mago-expect lint:no-literal-password - a made-up secret the tests compare with
        #[SensitiveParameter]
        private string $invitationSecret = 'bpi_0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef',
    ) {
    }

    #[Override]
    public function newApiTokenSecret(): string
    {
        return $this->secret;
    }

    #[Override]
    public function newInvitationSecret(): string
    {
        return $this->invitationSecret;
    }
}
