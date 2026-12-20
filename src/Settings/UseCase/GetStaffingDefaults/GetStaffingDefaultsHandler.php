<?php

declare(strict_types=1);

namespace App\Settings\UseCase\GetStaffingDefaults;

use App\Settings\Domain\InvalidStaffingDefaults;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\Settings;
use App\Shared\Domain\ReadAction;

/**
 * The staffing rule a new round gets, as the settings hold it: the stored minimum and maximum, or their defaults.
 * Patrol reads it when a round is created; the frontend reads the same pair in the public configuration.
 */
#[ReadAction]
final readonly class GetStaffingDefaultsHandler
{
    public function __construct(
        private SettingRepository $settings,
    ) {
    }

    /**
     * @throws InvalidStaffingDefaults when the stored pair cannot both hold
     */
    public function __invoke(GetStaffingDefaults $input): GetStaffingDefaultsOutput
    {
        $defaults = Settings::of($this->settings->all())->staffing();

        return new GetStaffingDefaultsOutput($defaults->minimumWalkers, $defaults->maximumWalkers);
    }
}
