<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * A host picks the database password, so the special characters in it come URL-encoded in DATABASE_URL. With the
 * "resolve" processor in doctrine.yaml, the text between two of those percent signs counts as the name of a parameter,
 * and nothing that uses the database starts. The connection is read, never opened.
 */
#[Group('integration')]
final class DatabaseUrlTest extends KernelTestCase
{
    private const string NAME = 'DATABASE_URL';

    private mixed $original = null;

    #[Override]
    protected function setUp(): void
    {
        $this->original = $_ENV[self::NAME] ?? null;
    }

    #[Override]
    protected function tearDown(): void
    {
        unset($_ENV[self::NAME]);
        if (null !== $this->original) {
            $_ENV[self::NAME] = $this->original;
        }

        parent::tearDown();
    }

    #[Test]
    public function a_password_with_several_encoded_characters_reaches_the_connection_as_typed(): void
    {
        $_ENV[self::NAME] = 'mysql://db_user:p%40ss%2Fw%23rd%25@database.example.org:3306/db_name?charset=utf8mb4';

        $connection = self::getContainer()->get(Connection::class);

        // @phpstan-ignore staticMethod.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        self::assertInstanceOf(Connection::class, $connection);
        self::assertSame('p@ss/w#rd%', $connection->getParams()['password'] ?? null);
    }
}
