<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\Problem;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ProblemTest extends TestCase
{
    /**
     * The status and the headers of such an exception come from the framework or a package, and tell a client nothing
     * it can act on.
     */
    #[Test]
    public function it_gives_a_failure_of_the_server_as_an_internal_error_without_its_headers(): void
    {
        $problem = Problem::of(new HttpException(503, 'The cache is full.', headers: ['X-Internal' => 'cache']));

        $this->assertSame([500, 'internal_error', []], [$problem->status, $problem->code, $problem->headers]);
    }
}
