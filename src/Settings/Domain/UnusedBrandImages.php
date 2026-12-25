<?php

declare(strict_types=1);

namespace App\Settings\Domain;

use App\Shared\Domain\Transaction;

/**
 * Removes the files of a logo or icon that a setting pointed at. The same upload always gets the same file names, so
 * another request may have put the image back in the meantime: under the lock on the settings, its files stay.
 */
final readonly class UnusedBrandImages
{
    public function __construct(
        private SettingRepository $settings,
        private BrandImages $images,
        private Transaction $transaction,
    ) {
    }

    public function removeAfterCommit(BrandImageKind $kind, string $version): void
    {
        $this->transaction->afterCommit(fn() => $this->transaction->run(function () use ($kind, $version): void {
            if ($version !== $this->settings->findForUpdate($kind->setting()->value)?->value()) {
                $this->images->remove($kind, $version);
            }
        }));
    }
}
