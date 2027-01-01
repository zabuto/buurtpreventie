<?php

declare(strict_types=1);

namespace App\Tests\Tools\Lit;

use App\Tools\Lit\HttpFetcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[Group('integration')]
final class HttpFetcherTest extends TestCase
{
    // @mago-expect lint:no-literal-password - a made-up token, sent nowhere
    private const string TOKEN = 'made-up';
    private const string AUTHORIZATION = 'Authorization: Bearer ' . self::TOKEN;

    /**
     * PHP repeats a header at the address a redirect names, on any host.
     */
    #[Test]
    public function it_sends_the_token_to_the_github_api_without_following_a_redirect(): void
    {
        $options = new HttpFetcher(timeoutSeconds: 1.0, token: self::TOKEN)->optionsFor('https://api.github.com/repos/lit/dist/tags?per_page=100');

        $this->assertContains(self::AUTHORIZATION, $options['header']);
        $this->assertSame(0, $options['follow_location']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherAddresses(): iterable
    {
        yield 'npm' => ['https://registry.npmjs.org/lit'];
        yield 'the files on GitHub' => ['https://raw.githubusercontent.com/lit/dist/abc/core/lit-core.min.js'];
        yield 'jsDelivr' => ['https://cdn.jsdelivr.net/gh/lit/dist@3.3.3/core/lit-core.min.js'];
        yield 'a host that starts with the name of the API' => ['https://api.github.com.example.org/'];
        yield 'the API as a user name' => ['https://api.github.com@example.org/'];
        yield 'the API over plain HTTP' => ['http://api.github.com/repos/lit/dist/tags'];
    }

    #[DataProvider('otherAddresses')]
    #[Test]
    public function it_sends_the_token_nowhere_else(string $url): void
    {
        $options = new HttpFetcher(timeoutSeconds: 1.0, token: self::TOKEN)->optionsFor($url);

        $this->assertNotContains(self::AUTHORIZATION, $options['header']);
    }

    /**
     * An empty variable is how a workflow gives a token it does not have.
     */
    #[Test]
    public function it_sends_no_header_for_an_empty_token(): void
    {
        $options = new HttpFetcher(timeoutSeconds: 1.0, token: '')->optionsFor('https://api.github.com/repos/lit/dist/tags');

        $this->assertSame(['User-Agent: vendor-lit'], $options['header']);
    }

    #[Test]
    public function it_names_the_status_of_an_answer_that_is_no_success(): void
    {
        $pipes = [];
        $server = \proc_open(
            [
                \PHP_BINARY,
                '-r',
                '$s = stream_socket_server("tcp://127.0.0.1:0"); echo stream_socket_get_name($s, false), "\n"; $c = stream_socket_accept($s, 10);'
                    . 'fread($c, 4096); fwrite($c, "HTTP/1.1 403 rate limit exceeded\r\nContent-Length: 0\r\nConnection: close\r\n\r\n"); fclose($c);',
            ],
            [1 => ['pipe', 'w']],
            $pipes,
        );
        $this->assertIsResource($server, 'PHP could not be started.');
        $url = \sprintf('http://%s/', \trim((string) \fgets($pipes[1])));

        try {
            $this->expectExceptionObject(new RuntimeException($url . ' could not be fetched: HTTP/1.1 403 rate limit exceeded.'));

            new HttpFetcher(timeoutSeconds: 5.0)->get($url);
        } finally {
            \fclose($pipes[1]);
            \proc_close($server);
        }
    }

    #[Test]
    public function it_tells_that_no_answer_came(): void
    {
        $this->expectExceptionObject(new RuntimeException('http://127.0.0.1:1/ could not be fetched: no answer.'));

        new HttpFetcher(timeoutSeconds: 1.0)->get('http://127.0.0.1:1/');
    }
}
