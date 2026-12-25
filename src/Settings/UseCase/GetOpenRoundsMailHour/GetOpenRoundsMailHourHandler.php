<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetOpenRoundsMailHour;

use App\Settings\Domain\SettingName;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\Settings;
use App\Shared\Domain\ReadAction;

/**
 * From which hour the scheduler mails walkers which rounds seek a buddy. For other modules only; no entry point.
 */
#[ReadAction]
final readonly class GetOpenRoundsMailHourHandler
{
    public function __construct(
        private SettingRepository $settings,
    ) {
    }

    public function __invoke(GetOpenRoundsMailHour $input): GetOpenRoundsMailHourOutput
    {
        return new GetOpenRoundsMailHourOutput(Settings::of($this->settings->all())->number(SettingName::OpenRoundsMailHour));
    }
}
