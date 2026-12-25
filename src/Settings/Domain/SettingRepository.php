<?php

declare(strict_types=1);

namespace App\Settings\Domain;

interface SettingRepository
{
    public function find(string $name): ?Setting;

    /**
     * @return list<Setting> every stored setting
     */
    public function all(): array;

    /**
     * Locks every setting until the running transaction ends and reads them as last committed: the values are checked
     * against each other, so two changes at once would each pass and together leave a set that is refused.
     *
     * @return list<Setting>
     */
    public function allForUpdate(): array;

    /**
     * One setting under the lock of allForUpdate().
     */
    public function findForUpdate(string $name): ?Setting;

    /**
     * Stores the setting when the running transaction commits.
     */
    public function add(Setting $setting): void;

    /**
     * Removes the setting when the running transaction commits, so it falls back to its default.
     */
    public function remove(Setting $setting): void;
}
