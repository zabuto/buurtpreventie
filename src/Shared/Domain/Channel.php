<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * How an action came in; the audit log records it with every entry.
 */
enum Channel: string
{
    case Web = 'web';
    case Api = 'api';
    case Mcp = 'mcp';
    case Cron = 'cron';
    case Console = 'console';

    /**
     * Whether an action comes in with an API token here, which a member hands to a script or an AI client.
     */
    public function usesToken(): bool
    {
        return self::Api === $this || self::Mcp === $this;
    }
}
