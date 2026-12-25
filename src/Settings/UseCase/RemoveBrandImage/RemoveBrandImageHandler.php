<?php

declare(strict_types=1);

namespace App\Settings\UseCase\RemoveBrandImage;

use App\Settings\Domain\InvalidSetting;
use App\Settings\Domain\SettingName;
use App\Settings\Domain\SettingRepository;
use App\Settings\Domain\UnusedBrandImages;
use App\Shared\Domain\AuditedAction;
use App\Shared\Domain\AuditTrail;
use App\Shared\Domain\Authorization;
use App\Shared\Domain\Transaction;
use App\Shared\Domain\WriteAction;
use Symfony\Component\Uid\Uuid;

/**
 * Removes the uploaded logo or icon, so the default applies. Its files go once that is committed, so a reader always
 * finds the files the setting names.
 */
#[WriteAction(authorization: 'settings.change', audit: 'setting.image_changed')]
final readonly class RemoveBrandImageHandler
{
    public function __construct(
        private SettingRepository $settings,
        private UnusedBrandImages $unusedImages,
        private Authorization $authorization,
        private AuditTrail $auditTrail,
        private Transaction $transaction,
    ) {
    }

    /**
     * @throws InvalidSetting
     */
    public function __invoke(RemoveBrandImage $input): void
    {
        $this->authorization->denyUnlessGranted('settings.change');

        $kind = $input->kind();
        $this->transaction->run(function () use ($kind): void {
            $name = $kind->setting()->value;
            $setting = $this->settings->findForUpdate($name);
            if (null === $setting) {
                return;
            }

            $version = $setting->value();
            $this->settings->remove($setting);
            $this->auditTrail->record(new AuditedAction('setting.image_changed', 'settings', Uuid::fromString(SettingName::SUBJECT_ID), [
                $name => ['old' => $version, 'new' => null],
            ]));
            $this->unusedImages->removeAfterCommit($kind, $version);
        });
    }
}
