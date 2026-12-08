<?php

namespace Tests\Unit\Installer;

use App\Support\Installer\EnvironmentChecker;
use Tests\TestCase;

/**
 * Nutzt storage_path()/base_path(), daher die Anwendungs-TestCase (statt
 * PHPUnit\Framework\TestCase) fuer einen gebooteten Container.
 */
class EnvironmentCheckerTest extends TestCase
{
    public function test_it_reports_all_expected_check_ids(): void
    {
        $checks = (new EnvironmentChecker())->run();
        $ids = array_column($checks, 'id');

        $this->assertContains('php_version', $ids);
        $this->assertContains('ext_pdo', $ids);
        $this->assertContains('writable_storage', $ids);
        $this->assertContains('build_assets', $ids);
    }

    public function test_php_version_check_passes_on_current_runtime(): void
    {
        $checks = (new EnvironmentChecker())->run();
        $phpCheck = collect($checks)->firstWhere('id', 'php_version');

        $this->assertNotNull($phpCheck);
        $this->assertTrue($phpCheck['passed']);
        $this->assertTrue($phpCheck['critical']);
    }

    public function test_missing_optional_build_assets_do_not_block_critical_passed(): void
    {
        $checker = new EnvironmentChecker();
        $checks = $checker->run();
        $buildCheck = collect($checks)->firstWhere('id', 'build_assets');

        $this->assertNotNull($buildCheck);
        $this->assertFalse($buildCheck['critical']);

        // Ein fehlender, nicht-kritischer Check darf allCriticalPassed()
        // nicht beeinflussen, unabhaengig davon, ob public/build in
        // diesem Checkout existiert.
        $criticalOnlyPassed = collect($checks)
            ->where('critical', true)
            ->every(fn (array $check) => $check['passed']);

        $this->assertSame($criticalOnlyPassed, $checker->allCriticalPassed());
    }
}
