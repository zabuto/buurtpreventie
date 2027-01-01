<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Filesystem\Filesystem;

/**
 * The folder in which one PHPUnit run keeps what the app writes: sessions, locks and uploads. Two runs on one machine
 * never touch each other's files, and none of them reach the folders of the development app.
 *
 * The variables go into $_SERVER and $_ENV for the kernel and into the process environment for bin/console and every
 * other process a test starts.
 */
final readonly class RunFolder
{
    private const array FOLDER_OF_VARIABLE = ['STATE_DIR' => 'state', 'UPLOAD_DIR' => 'uploads'];

    private function __construct(
        public string $path,
    ) {
    }

    public static function create(): self
    {
        $path = \sys_get_temp_dir() . '/buurtpreventie-tests-' . \bin2hex(\random_bytes(6));
        // Sessions of real logins stand in it.
        new Filesystem()->mkdir($path, 0o700);

        foreach (self::FOLDER_OF_VARIABLE as $variable => $folder) {
            $_SERVER[$variable] = $path . '/' . $folder;
            $_ENV[$variable] = $path . '/' . $folder;
            \putenv($variable . '=' . $path . '/' . $folder);
        }

        return new self($path);
    }

    public function remove(): void
    {
        new Filesystem()->remove($this->path);
    }
}
