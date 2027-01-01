<?php

declare(strict_types=1);

namespace App\Tests\Settings\Infrastructure\Persistence;

use App\Settings\Domain\Setting;
use App\Settings\Infrastructure\Persistence\DoctrineSettingRepository;
use App\Tests\Database\TestDatabase;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

#[Group('database')]
final class DoctrineSettingRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private DoctrineSettingRepository $repository;

    #[Override]
    protected function setUp(): void
    {
        TestDatabase::require();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        // @phpstan-ignore method.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
        $this->repository = new DoctrineSettingRepository($entityManager);
    }

    #[Test]
    public function it_finds_a_setting_by_name_with_its_changed_value(): void
    {
        $name = 'test.' . Uuid::v7()->toRfc4122();
        $setting = Setting::of($name, '2');
        $this->repository->add($setting);
        $this->entityManager->flush();
        $setting->change('3');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $read = $this->entityManager->wrapInTransaction(fn(): ?Setting => $this->repository->findForUpdate($name));

        $this->assertSame('3', $read?->value());
    }

    #[Test]
    public function it_finds_no_setting_by_an_unknown_name(): void
    {
        $read = $this->entityManager->wrapInTransaction(fn(): ?Setting => $this->repository->findForUpdate('test.' . Uuid::v7()->toRfc4122()));

        $this->assertNull($read);
    }

    /**
     * Reading the settings for a change adds the row, so it is there for every read after that.
     */
    #[Test]
    public function it_gives_every_setting_without_the_row_that_a_change_locks(): void
    {
        $name = 'test.' . Uuid::v7()->toRfc4122();
        $this->repository->add(Setting::of($name, '2'));
        $this->entityManager->flush();

        $forUpdate = $this->entityManager->wrapInTransaction($this->repository->allForUpdate(...));
        $read = $this->repository->all();

        $this->assertSame('', $this->entityManager->getConnection()->fetchOne("SELECT value FROM setting WHERE name = 'lock'"));
        foreach (['all' => $read, 'for update' => $forUpdate] as $kind => $settings) {
            $names = \array_map(static fn(Setting $setting): string => $setting->name(), $settings);
            $this->assertContains($name, $names, $kind);
            $this->assertNotContains('lock', $names, $kind);
        }
    }
}
