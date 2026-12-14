<?php

namespace App\Support\Update;

use Illuminate\Support\Facades\Artisan;

/**
 * Kleine Hülle um Laravels dokumentierten Wartungsmodus-Geheimnis-Bypass
 * (`php artisan down --secret=...` / `php artisan up`), damit sowohl
 * UpdateController::enableMaintenanceMode()/disableMaintenanceMode() als
 * auch PackageInstaller (signierte Pakete einspielen) denselben,
 * einzigen Mechanismus verwenden. Reines Refactoring ohne
 * Verhaltensänderung gegenüber dem bisherigen, direkt in
 * UpdateController enthaltenen Code (siehe docs/DECISIONS.md "M08
 * (Betriebsbereitschaft, Browser-Update-Assistent)" zur Begründung des
 * Mechanismus selbst).
 */
final class MaintenanceMode
{
    public static function isActive(): bool
    {
        return app()->isDownForMaintenance();
    }

    public static function enable(): void
    {
        if (self::isActive()) {
            return;
        }

        Artisan::call('down', ['--secret' => UpdateSecret::ensure(), '--retry' => 60]);
    }

    public static function disable(): void
    {
        if (! self::isActive()) {
            return;
        }

        Artisan::call('up');
    }
}
