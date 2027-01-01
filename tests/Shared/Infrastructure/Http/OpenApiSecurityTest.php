<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Tests\Support\OpenApiOperations;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The description tells a client how to log in for every operation: with a session or an API token, unless it is
 * listed here.
 */
#[Group('functional')]
final class OpenApiSecurityTest extends WebTestCase
{
    /**
     * Confirming a password sits among the open paths, yet confirms it for a session there already is. A password, roles
     * and an erasure take a recent login, which a token never is.
     */
    private const array SESSION_ONLY = [
        'DELETE /api/v1/admin/members/{memberId}',
        'DELETE /api/v1/me/tokens/{tokenId}',
        'GET /api/v1/admin/api-tokens',
        'GET /api/v1/me/tokens',
        'POST /api/v1/admin/members/{memberId}/api-tokens/revoke',
        'POST /api/v1/auth/confirm',
        'POST /api/v1/me/tokens',
        'PUT /api/v1/admin/members/{memberId}/roles',
        'PUT /api/v1/me/password',
    ];

    private const array WITHOUT_LOGIN = [
        'GET /api/v1/config',
        'GET /api/v1/health',
        'GET /api/v1/manifest.webmanifest',
        'GET /api/v1/media/brand/{file}',
        'POST /api/v1/auth/invitation',
        'POST /api/v1/auth/login',
        'POST /api/v1/auth/login-code',
        'POST /api/v1/auth/login-code/verify',
        'POST /api/v1/auth/logout',
    ];

    #[Test]
    public function it_names_how_a_client_logs_in_for_every_operation(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/docs.json');
        $operations = OpenApiOperations::fromJson((string) $client->getResponse()->getContent());

        $byLogin = ['session' => [], '' => [], 'session or apiToken' => []];
        foreach ($operations->keys() as $operation) {
            $byLogin[\implode(' or ', $operations->operations[$operation]['security'])][] = $operation;
        }

        $this->assertNotSame([], $byLogin['session or apiToken']);
        unset($byLogin['session or apiToken']);
        $this->assertSame(['session' => self::SESSION_ONLY, '' => self::WITHOUT_LOGIN], $byLogin);
    }
}
