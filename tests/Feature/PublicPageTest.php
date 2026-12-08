<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * M01-A06 (sinngemäß, Vorstufe): die öffentliche Informationsseite ist
 * ohne Anmeldung erreichbar und zeigt keine Methodeninhalte. Der
 * eigentliche Test gegen geschützte Routen ohne SSO folgt ab M02, sobald
 * es geschützte Routen gibt.
 */
class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_information_page_is_reachable_without_login(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Information')
        );
    }
}
