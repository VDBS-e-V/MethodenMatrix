<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * CI/Testumgebung baut keine Vite-Assets (siehe .github/workflows/ci.yml,
     * Job "PHP (Tests, Pint, Larastan)"); ohne diesen Aufruf schlaegt jeder
     * Request auf eine Seite mit @vite(...) mit ViteManifestNotFoundException
     * fehl, da public/build/manifest.json in diesem Job nicht existiert.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
