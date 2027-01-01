<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Http;

use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * What a production installation writes to the PHP error log, the only place that says why a login or token was refused.
 */
#[Group('functional')]
final class ProductionLogTest extends KernelTestCase
{
    private string $log;
    private string $previousLog;

    #[Override]
    protected function setUp(): void
    {
        $this->log = (string) \tempnam(\sys_get_temp_dir(), 'log');
        // @mago-expect lint:no-ini-set - the log of the test must not be the one of the machine
        $this->previousLog = (string) \ini_set('error_log', $this->log);
    }

    #[Override]
    protected function tearDown(): void
    {
        // @mago-expect lint:no-ini-set - puts the setting of the machine in place after the test
        \ini_set('error_log', $this->previousLog);
        \unlink($this->log);
        parent::tearDown();
    }

    #[Test]
    public function it_says_why_a_request_without_a_login_was_refused(): void
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => true]);

        $response = $kernel->handle(Request::create('https://buurtpreventie.example.org/api/v1/me'));

        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('[notice]', (string) \file_get_contents($this->log));
    }

    /**
     * Any scanner can send plain HTTP, and an error for each would hide the ones the admin has to act on. The log takes
     * notices and up, so an answer without a line means the refusal is below that.
     */
    #[Test]
    public function it_leaves_a_refused_request_over_plain_http_out(): void
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => true]);

        $response = $kernel->handle(Request::create('http://buurtpreventie.example.org/api/v1/me'));

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('', (string) \file_get_contents($this->log));
    }

    /**
     * The router puts the page a request came from into its message.
     */
    #[Test]
    public function it_writes_a_line_break_a_client_sent_as_text(): void
    {
        $kernel = self::bootKernel(['environment' => 'prod', 'debug' => true]);

        $kernel->handle(Request::create('https://buurtpreventie.example.org/nothing-here', server: ['HTTP_REFERER' => "a\n[notice] b"]));

        $this->assertStringContainsString('a\n[notice] b', (string) \file_get_contents($this->log));
    }
}
