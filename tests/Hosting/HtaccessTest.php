<?php

declare(strict_types=1);

namespace App\Tests\Hosting;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The rules of .htaccess and public/.htaccess in a real Apache, on a small copy of the project. Skipped where Apache is
 * not installed; macOS and the runners of GitHub have it.
 */
#[Group('integration')]
final class HtaccessTest extends TestCase
{
    private const string PROJECT = __DIR__ . '/../..';
    private const array HTTPS = ['X-Forwarded-Proto: https'];

    private string $folder;
    private ?ApacheServer $server = null;

    #[Override]
    protected function setUp(): void
    {
        $this->folder = \sys_get_temp_dir() . '/htaccess-' . \bin2hex(\random_bytes(6));
        if (!ApacheServer::isInstalled()) {
            $this->markTestSkipped('Apache with mod_rewrite is not installed.');
        }

        $files = new Filesystem();
        $files->copy(self::PROJECT . '/.htaccess', $this->folder . '/web/buurtpreventie/.htaccess');
        $files->copy(self::PROJECT . '/public/.htaccess', $this->folder . '/web/buurtpreventie/public/.htaccess');
        foreach ([
            'index.php' => 'front controller of the project root',
            '.env.local' => 'secret',
            'composer.json' => 'secret',
            'shared/settings' => 'secret',
            'src/Kernel.php' => 'secret',
            'public/index.php' => 'front controller of public',
            'public/robots.txt' => 'robots',
            'public/app/index.html' => 'start page of the app',
        ] as $name => $content) {
            $files->dumpFile($this->folder . '/web/buurtpreventie/' . $name, $content);
        }
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->server?->stop();
        new Filesystem()->remove($this->folder);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function addressesInAPath(): iterable
    {
        yield 'the settings and secrets' => ['/.env.local', 'front controller of the project root'];
        yield 'a file next to the code' => ['/composer.json', 'front controller of the project root'];
        yield 'a file in shared/' => ['/shared/settings', 'front controller of the project root'];
        yield 'the code' => ['/src/Kernel.php', 'front controller of the project root'];
        yield 'the secrets by way of public/' => ['/public/%2e%2e/.env.local', 'front controller of the project root'];
        yield 'an address of the API' => ['/api/v1/health', 'front controller of the project root'];
        yield 'the app folder itself' => ['/', 'front controller of the project root'];
        yield 'a file in public/' => ['/robots.txt', 'robots'];
        yield 'the app' => ['/app/', 'start page of the app'];
    }

    #[DataProvider('addressesInAPath')]
    #[Test]
    public function the_project_in_the_web_folder_serves_only_what_is_in_public(string $path, string $expected): void
    {
        $answer = $this->inAPath()->request('/buurtpreventie' . $path, headers: self::HTTPS);

        $this->assertSame([200, $expected], [$answer['status'], $answer['body']]);
    }

    /**
     * Apache checks access before it rewrites, so a guard inside IfModule would leave the project open here.
     */
    #[Test]
    public function the_project_in_the_web_folder_serves_nothing_without_mod_rewrite(): void
    {
        $this->server = ApacheServer::start($this->folder, $this->folder . '/web', []);

        $answer = $this->server->request('/buurtpreventie/composer.json', headers: self::HTTPS);

        $this->assertSame(500, $answer['status']);
        $this->assertStringNotContainsString('secret', $answer['body']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function addressesOnADomain(): iterable
    {
        yield 'an address of the API' => ['/api/v1/health', 'front controller of public'];
        yield 'a file in public/' => ['/robots.txt', 'robots'];
        yield 'the app' => ['/app/', 'start page of the app'];
    }

    #[DataProvider('addressesOnADomain')]
    #[Test]
    public function public_as_the_document_root_sends_all_but_files_to_its_front_controller(string $path, string $expected): void
    {
        $answer = $this->onADomain()->request($path, headers: self::HTTPS);

        $this->assertSame([200, $expected], [$answer['status'], $answer['body']]);
    }

    #[Test]
    public function a_page_asked_for_over_http_moves_to_the_same_address_over_https(): void
    {
        $server = $this->inAPath();

        $answer = $server->request('/buurtpreventie/api/v1/rounds?from=2026-11-01');

        $this->assertSame(301, $answer['status']);
        $this->assertContains(\sprintf('Location: https://%s/buurtpreventie/api/v1/rounds?from=2026-11-01', $server->host()), $answer['headers']);
    }

    /**
     * Its content has crossed the network by then; the app refuses it instead.
     */
    #[Test]
    public function a_change_sent_over_http_is_not_redirected(): void
    {
        $answer = $this->inAPath()->request('/buurtpreventie/api/v1/rounds', 'POST');

        $this->assertNotSame(301, $answer['status']);
    }

    /**
     * The addresses in the app are relative, so without the slash they point one level too high.
     */
    #[Test]
    public function the_app_without_a_slash_moves_to_the_address_with_one(): void
    {
        $server = $this->inAPath();

        $answer = $server->request('/buurtpreventie/app', headers: self::HTTPS);

        $this->assertSame(301, $answer['status']);
        $this->assertContains(\sprintf('Location: https://%s/buurtpreventie/app/', $server->host()), $answer['headers']);
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function installations(): iterable
    {
        yield 'in a path' => [true, '/buurtpreventie/mcp'];
        yield 'on a domain' => [false, '/mcp'];
    }

    /**
     * Apache keeps the header from PHP over FastCGI, and without it API tokens and MCP fail.
     */
    #[DataProvider('installations')]
    #[Test]
    public function php_gets_the_authorization_header(bool $isInAPath, string $path): void
    {
        $server = $isInAPath ? $this->inAPath() : $this->onADomain();

        $answer = $server->request($path, headers: [...self::HTTPS, 'Authorization: Bearer made-up']);

        $forPhp = \array_find($answer['headers'], static fn(string $header): bool => \str_starts_with($header, 'X-Authorization-For-Php:'));
        $this->assertStringContainsString('Bearer made-up', (string) $forPhp);
    }

    private function inAPath(): ApacheServer
    {
        return $this->server = ApacheServer::start($this->folder, $this->folder . '/web', ['rewrite', 'headers', 'dir']);
    }

    private function onADomain(): ApacheServer
    {
        return $this->server = ApacheServer::start($this->folder, $this->folder . '/web/buurtpreventie/public', ['rewrite', 'headers', 'dir']);
    }
}
