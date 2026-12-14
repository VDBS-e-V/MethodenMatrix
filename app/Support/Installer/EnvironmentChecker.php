<?php

namespace App\Support\Installer;

/**
 * Technische Systempruefung fuer den Installer (M01.4): PHP-Version,
 * benoetigte Erweiterungen, Schreibrechte (docs/ACCEPTANCE_TESTS.md
 * M01-A02). Rein lesend, keine Seiteneffekte.
 */
final class EnvironmentChecker
{
    private const MINIMUM_PHP_VERSION = '8.2.0';

    /** @var list<string> */
    private const REQUIRED_EXTENSIONS = [
        'pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer',
        'ctype', 'json', 'fileinfo', 'curl', 'dom', 'filter', 'hash', 'session', 'xml',
        // sodium (M08): PackageVerifier prueft die Signatur jedes
        // Update-Pakets mit sodium_crypto_sign_verify_detached(). Fehlt die
        // Erweiterung, kann ueberhaupt kein Update eingespielt werden -
        // soll daher schon hier auffallen, nicht erst beim ersten Update.
        'sodium',
    ];

    /**
     * @return list<array{id: string, label: string, passed: bool, critical: bool, hint: ?string}>
     */
    public function run(): array
    {
        $checks = [
            [
                'id' => 'php_version',
                'label' => 'PHP-Version mindestens '.self::MINIMUM_PHP_VERSION,
                'passed' => version_compare(PHP_VERSION, self::MINIMUM_PHP_VERSION, '>='),
                'critical' => true,
                'hint' => 'Aktuell installiert: PHP '.PHP_VERSION,
            ],
        ];

        foreach (self::REQUIRED_EXTENSIONS as $extension) {
            $checks[] = [
                'id' => 'ext_'.$extension,
                'label' => 'PHP-Erweiterung "'.$extension.'"',
                'passed' => extension_loaded($extension),
                'critical' => true,
                'hint' => null,
            ];
        }

        foreach ($this->writablePaths() as $id => [$label, $path]) {
            $checks[] = [
                'id' => $id,
                'label' => $label,
                'passed' => is_writable($path),
                'critical' => true,
                'hint' => $path,
            ];
        }

        $checks[] = [
            'id' => 'build_assets',
            'label' => 'Kompilierte Frontend-Assets (public/build)',
            'passed' => is_file(public_path('build/manifest.json')),
            'critical' => false,
            'hint' => 'Wird im Deploy-Paket mitgeliefert (M01.5); fehlt erwartungsgemaess in einem reinen Entwicklungs-Checkout ohne vorherigen "npm run build".',
        ];

        return $checks;
    }

    public function allCriticalPassed(): bool
    {
        foreach ($this->run() as $check) {
            if ($check['critical'] && ! $check['passed']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    private function writablePaths(): array
    {
        return [
            'writable_storage' => ['Schreibrecht für "storage/"', storage_path()],
            'writable_bootstrap_cache' => ['Schreibrecht für "bootstrap/cache/"', base_path('bootstrap/cache')],
            'writable_env' => [
                'Schreibrecht für ".env"',
                is_file(base_path('.env')) ? base_path('.env') : base_path(),
            ],
        ];
    }
}
