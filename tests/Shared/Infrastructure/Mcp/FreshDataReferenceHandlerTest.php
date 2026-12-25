<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Mcp;

use App\Identity\Domain\TokenScope;
use App\Settings\Domain\Setting;
use App\Settings\Domain\SettingRepository;
use App\Shared\Infrastructure\Mcp\ProblemReferenceHandler;
use App\Tests\Database\TestDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Mcp\Capability\Registry\ResourceReference;
use Mcp\Schema\ResourceDefinition;
use Mcp\Server\Session\InMemorySessionStore;
use Mcp\Server\Session\Session;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * The process of mcp:server answers call after call, while the app changes the same data in other processes.
 */
#[Group('database')]
final class FreshDataReferenceHandlerTest extends KernelTestCase
{
    #[Test]
    public function every_call_reads_what_changed_since_the_one_before(): void
    {
        TestDatabase::require();
        $entityManager = self::service(EntityManagerInterface::class);
        $settings = self::service(SettingRepository::class);
        $settings->add(Setting::of('test.fresh', 'before'));
        $entityManager->flush();
        $token = new UsernamePasswordToken(new InMemoryUser('member', null), 'mcp');
        $token->setAttribute('scopes', [TokenScope::Read]);
        self::service(TokenStorageInterface::class)->setToken($token);
        $references = self::service(ProblemReferenceHandler::class);
        $element = new ResourceReference(
            new ResourceDefinition('buurtpreventie://sample', 'sample'),
            static fn(): ?string => $settings->find('test.fresh')?->value(),
        );

        $first = $references->handle($element, ['_session' => new Session(new InMemorySessionStore())]);
        $entityManager->getConnection()->executeStatement("UPDATE setting SET value = 'after' WHERE name = 'test.fresh'");
        $second = $references->handle($element, ['_session' => new Session(new InMemorySessionStore())]);

        $this->assertSame(['before', 'after'], [$first, $second]);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
