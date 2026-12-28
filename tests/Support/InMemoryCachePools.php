<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Override;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Counts login attempts, token requests and mails in a plain ArrayAdapter per kernel, so one test never throttles another; a
 * cache pool would be emptied between two requests of one client. Runs after the cache pool pass, which restores every
 * configured pool.
 */
final readonly class InMemoryCachePools implements CompilerPassInterface
{
    #[Override]
    public function process(ContainerBuilder $container): void
    {
        $container->setDefinition('cache.login_attempts', new Definition(ArrayAdapter::class))->setPublic(true);
        $container->setDefinition('cache.token_requests', new Definition(ArrayAdapter::class))->setPublic(true);
        $container->setDefinition('cache.mail_turns', new Definition(ArrayAdapter::class))->setPublic(true);
    }
}
