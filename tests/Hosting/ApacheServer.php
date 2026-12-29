<?php

declare(strict_types=1);

namespace App\Tests\Hosting;

use RuntimeException;

/**
 * An Apache of its own on a free port of this machine, for a test of the rules in the .htaccess files. It reads no
 * configuration of the machine and runs no PHP: a front controller answers with its own source, which tells the two
 * front controllers apart.
 */
final readonly class ApacheServer
{
    private const array BINARIES = ['/usr/sbin/apache2', '/usr/sbin/httpd'];
    private const array MODULE_FOLDERS = ['/usr/lib/apache2/modules', '/usr/libexec/apache2', '/usr/lib64/httpd/modules'];
    private const float START_TIMEOUT_SECONDS = 10.0;

    /**
     * @param resource $process
     */
    private function __construct(
        private mixed $process,
        private int $port,
    ) {
    }

    public static function isInstalled(): bool
    {
        return null !== self::binary() && null !== self::moduleFolder();
    }

    /**
     * @param string $folder for the configuration and the log
     * @param list<string> $modules besides the ones every Apache needs
     */
    public static function start(string $folder, string $documentRoot, array $modules): self
    {
        $port = self::freePort();
        $configuration = $folder . '/apache.conf';
        \file_put_contents($configuration, self::configuration($folder, $documentRoot, $port, $modules));
        $log = ['file', $folder . '/apache.log', 'a'];
        $process = \proc_open([(string) self::binary(), '-X', '-f', $configuration], [1 => $log, 2 => $log], $pipes);
        if (!\is_resource($process)) {
            throw new RuntimeException('Apache did not start.');
        }

        $server = new self($process, $port);
        if (!$server->answersInTime()) {
            $server->stop();

            throw new RuntimeException('Apache does not answer: ' . \file_get_contents($folder . '/apache.log'));
        }

        return $server;
    }

    public function stop(): void
    {
        \proc_terminate($this->process);
        \proc_close($this->process);
    }

    public function host(): string
    {
        return '127.0.0.1:' . $this->port;
    }

    /**
     * @param list<string> $headers
     *
     * @return array{status: int, headers: list<string>, body: string} without following a redirect
     */
    public function request(string $path, string $method = 'GET', array $headers = []): array
    {
        $body = \file_get_contents('http://' . $this->host() . $path, false, \stream_context_create(['http' => [
            'method' => $method,
            'header' => $headers,
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5.0,
        ]]));
        $answer = \http_get_last_response_headers() ?? [];

        return ['status' => (int) \substr($answer[0] ?? '', 9, 3), 'headers' => $answer, 'body' => (string) $body];
    }

    private function answersInTime(): bool
    {
        $deadline = \microtime(true) + self::START_TIMEOUT_SECONDS;
        while (\microtime(true) < $deadline && \proc_get_status($this->process)['running']) {
            if ($this->answers()) {
                return true;
            }

            \usleep(20_000);
        }

        return false;
    }

    private function answers(): bool
    {
        // PHP raises a warning until Apache listens.
        \set_error_handler(static fn(): bool => true);
        try {
            return \is_resource(\fsockopen('127.0.0.1', $this->port, timeout: 1.0));
        } finally {
            \restore_error_handler();
        }
    }

    /**
     * @param list<string> $modules
     */
    private static function configuration(string $folder, string $documentRoot, int $port, array $modules): string
    {
        $lines = [
            \sprintf('ServerRoot "%s"', $folder),
            \sprintf('Listen 127.0.0.1:%d', $port),
            'ServerName 127.0.0.1',
            \sprintf('PidFile "%s/apache.pid"', $folder),
            \sprintf('ErrorLog "%s/apache.log"', $folder),
        ];
        // mod_dir crashes on a request for a folder without mod_mime.
        foreach (['mpm_prefork', 'unixd', 'authz_core', 'mime', ...$modules] as $module) {
            $file = \sprintf('%s/mod_%s.so', (string) self::moduleFolder(), $module);
            // A distribution may have built a module into the binary.
            if (\is_file($file)) {
                $lines[] = \sprintf('LoadModule %s_module "%s"', $module, $file);
            }
        }

        return \implode("\n", [
            ...$lines,
            '<IfModule mod_mime.c>',
            'TypesConfig /dev/null',
            '</IfModule>',
            \sprintf('DocumentRoot "%s"', $documentRoot),
            '<Directory />',
            'AllowOverride None',
            '</Directory>',
            \sprintf('<Directory "%s">', $documentRoot),
            'AllowOverride All',
            'Require all granted',
            '</Directory>',
            '<IfModule mod_headers.c>',
            'Header always set X-Authorization-For-Php "%{HTTP_AUTHORIZATION}e %{REDIRECT_HTTP_AUTHORIZATION}e"',
            '</IfModule>',
            '',
        ]);
    }

    private static function binary(): ?string
    {
        return \array_find(self::BINARIES, static fn(string $binary): bool => \is_executable($binary));
    }

    private static function moduleFolder(): ?string
    {
        return \array_find(self::MODULE_FOLDERS, static fn(string $folder): bool => \is_file($folder . '/mod_rewrite.so'));
    }

    private static function freePort(): int
    {
        $socket = \stream_socket_server('tcp://127.0.0.1:0');
        if (false === $socket) {
            throw new RuntimeException('This machine gives no free port.');
        }

        $name = (string) \stream_socket_get_name($socket, remote: false);
        \fclose($socket);

        return (int) \substr($name, 1 + (int) \strrpos($name, ':'));
    }
}
