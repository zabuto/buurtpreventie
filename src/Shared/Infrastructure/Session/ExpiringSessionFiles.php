<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Session;

use Override;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\NativeFileSessionHandler;

/**
 * Session files that end once nobody used them for `session.gc_maxlifetime` seconds. PHP applies that limit only to the
 * files it cleans up, and it opens the session of the request before it cleans up, so an old session would open once
 * more. An ended session reads as an empty one, for which PHP hands out a new id.
 */
final class ExpiringSessionFiles extends NativeFileSessionHandler
{
    public function __construct(
        #[Autowire(param: 'session.save_path')]
        private readonly string $folder,
    ) {
        parent::__construct($folder);
    }

    #[Override]
    public function read(#[SensitiveParameter] string $id): string|false
    {
        $file = $this->folder . '/sess_' . $id;
        if (\is_file($file) && (int) \filemtime($file) < (\time() - (int) \ini_get('session.gc_maxlifetime'))) {
            return '';
        }

        return parent::read($id);
    }
}
