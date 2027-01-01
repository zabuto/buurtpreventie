<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure\Mcp;

use App\Identity\Domain\TokenScope;
use App\Identity\Infrastructure\Security\InsufficientScope;
use App\Shared\Infrastructure\Mcp\ProblemReferenceHandler;
use App\Tests\Support\McpTestCase;
use Mcp\Capability\Registry\PromptReference;
use Mcp\Capability\Registry\ReferenceHandlerInterface;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Schema\Prompt;
use Mcp\Schema\ResourceDefinition;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * The scope of a call over STDIO, where no firewall checks a request before it reaches the server.
 */
#[Group('functional')]
final class ScopedReferenceHandlerTest extends McpTestCase
{
    /**
     * @return iterable<string, array{PromptReference|ResourceReference}>
     */
    public static function elementsThatOnlyRead(): iterable
    {
        yield 'a resource' => [new ResourceReference(new ResourceDefinition('buurtpreventie://sample', 'sample'), static fn(): string => 'read')];
        yield 'a prompt' => [new PromptReference(new Prompt('sample'), static fn(): string => 'read')];
    }

    #[DataProvider('elementsThatOnlyRead')]
    #[Test]
    public function it_refuses_a_token_without_the_read_scope(PromptReference|ResourceReference $element): void
    {
        self::mcpBrowser();
        self::holdToken(TokenScope::Write);

        $this->expectException(InsufficientScope::class);

        self::references()->handle($element, ['_session' => new Session(new InMemorySessionStore())]);
    }

    #[DataProvider('elementsThatOnlyRead')]
    #[Test]
    public function it_admits_a_token_with_the_read_scope(PromptReference|ResourceReference $element): void
    {
        self::mcpBrowser();
        self::holdToken(TokenScope::Read);

        $answer = self::references()->handle($element, ['_session' => new Session(new InMemorySessionStore())]);

        $this->assertSame('read', $answer);
    }

    private static function holdToken(TokenScope $scope): void
    {
        $token = new UsernamePasswordToken(new InMemoryUser('member', null), 'mcp');
        $token->setAttribute('scopes', [$scope]);
        self::service(TokenStorageInterface::class)->setToken($token);
    }

    private static function references(): ReferenceHandlerInterface
    {
        return self::service(ProblemReferenceHandler::class);
    }
}
