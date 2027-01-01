<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Notification;

use App\Settings\Domain\BrandImageKind;
use App\Settings\Domain\Setting;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Notification\MailNotifier;
use App\Tests\Membership\Fake\InMemoryMemberRepository;
use App\Tests\Membership\Fake\MemberFixture;
use App\Tests\Settings\Fake\InMemoryBrandImages;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use App\Tests\Settings\Fake\TestImages;
use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * The branding a mail carries, read through one snapshot: the renderer and the notifier each ask for several values.
 */
#[Group('functional')]
final class MailNotifierBrandingTest extends ApiTestCase
{
    #[Test]
    public function it_reads_the_settings_and_the_logo_once_per_mail(): void
    {
        self::bootKernel();
        $settings = self::service(InMemorySettingRepository::class);
        $images = self::service(InMemoryBrandImages::class);
        $settings->add(Setting::of('brand.logo', $images->store(BrandImageKind::Logo, TestImages::png(600, 200))));
        $member = MemberFixture::stored(self::service(InMemoryMemberRepository::class), 'sam@example.org', 'Sam Carter', 'Sam C.');
        $settingReads = $settings->allReads;
        $imageReads = $images->contentReads;

        self::service(MailNotifier::class)->send(new Notification($member->id(), 'account.login_code', ['code' => '4829 1375', 'minutes' => 60]));

        $this->assertSame([1, 1], [$settings->allReads - $settingReads, $images->contentReads - $imageReads]);
    }
}
