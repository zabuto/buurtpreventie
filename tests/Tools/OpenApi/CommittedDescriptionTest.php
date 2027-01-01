<?php

declare(strict_types=1);

namespace App\Tests\Tools\OpenApi;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The app serves only the built file, so a route, input or output that changes without a new build would leave clients
 * with a description of an API that does not exist.
 */
#[Group('functional')]
final class CommittedDescriptionTest extends KernelTestCase
{
    private const string FILE = __DIR__ . '/../../../src/Maintenance/Infrastructure/ApiDescription/openapi.json';

    #[Test]
    public function the_committed_description_matches_the_code(): void
    {
        $dump = new CommandTester(new Application(self::bootKernel())->find('nelmio:apidoc:dump'));

        $dump->execute([]);

        $this->assertJsonStringEqualsJsonFile(self::FILE, $dump->getDisplay(), 'Run "composer openapi" and commit openapi.json.');
    }
}
