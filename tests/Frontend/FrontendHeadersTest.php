<?php

declare(strict_types=1);

namespace App\Tests\Frontend;

use App\Tests\Support\FrontendHeaders;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Apache serves the frontend without PHP, so these headers come from frontend/.htaccess alone. A policy that allows
 * inline code would let text from a member run as a script.
 */
#[Group('integration')]
final class FrontendHeadersTest extends TestCase
{
    #[Test]
    public function every_file_of_the_frontend_gets_exactly_these_headers(): void
    {
        $headers = FrontendHeaders::all();

        $this->assertSame(
            [
                'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'; manifest-src 'self'; worker-src 'self'",
                'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'Cross-Origin-Opener-Policy' => 'same-origin',
                'Cache-Control' => 'no-cache',
                'X-Robots-Tag' => 'noindex, nofollow',
            ],
            $headers,
        );
    }
}
