<?php

declare(strict_types=1);

namespace App\Tests\Settings\UseCase\GetOpenRoundsMailHour;

use App\Settings\Domain\Setting;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHour;
use App\Settings\UseCase\GetOpenRoundsMailHour\GetOpenRoundsMailHourHandler;
use App\Tests\Settings\Fake\InMemorySettingRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GetOpenRoundsMailHourHandlerTest extends TestCase
{
    #[Test]
    public function it_gives_the_hour_the_association_set(): void
    {
        $settings = new InMemorySettingRepository();
        $settings->add(Setting::of('patrol.open_rounds_mail_hour', '18'));

        $output = new GetOpenRoundsMailHourHandler($settings)(new GetOpenRoundsMailHour());

        $this->assertSame(18, $output->hour);
    }

    #[Test]
    public function it_mails_at_nine_in_the_morning_by_default(): void
    {
        $output = new GetOpenRoundsMailHourHandler(new InMemorySettingRepository())(new GetOpenRoundsMailHour());

        $this->assertSame(9, $output->hour);
    }
}
