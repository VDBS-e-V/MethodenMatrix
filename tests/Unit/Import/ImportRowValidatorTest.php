<?php

namespace Tests\Unit\Import;

use App\Modules\Import\Services\ImportRowValidator;
use App\Modules\Methods\Services\HtmlSanitizerService;
use Tests\TestCase;

/**
 * Formatversion 3 (docs/DECISIONS.md 2026-12-26, IMPORT_CONTRACT.md):
 * `material_nicht_erforderlich` entspricht dem gleichnamigen Schalter im
 * Editor - bei "ja" wird ein trotzdem ausgefülltes `material`-Feld
 * ignoriert statt einen Fehler zu erzeugen, analog zu
 * `gruppengroesse_max`/`gruppengroesse_unbegrenzt`.
 */
class ImportRowValidatorTest extends TestCase
{
    private function validator(): ImportRowValidator
    {
        return new ImportRowValidator(new HtmlSanitizerService);
    }

    public function test_material_nicht_erforderlich_ja_overrides_a_filled_material_field(): void
    {
        $result = $this->validator()->validate([
            'material' => '<p>Moderationskarten</p>',
            'material_nicht_erforderlich' => 'ja',
        ]);

        $this->assertTrue($result['fields']['material_not_required']);
        $this->assertNull($result['fields']['material_html']);
        $this->assertArrayNotHasKey('material_nicht_erforderlich', $result['errors']);
    }

    public function test_material_nicht_erforderlich_nein_keeps_the_material_field(): void
    {
        $result = $this->validator()->validate([
            'material' => '<p>Moderationskarten</p>',
            'material_nicht_erforderlich' => 'nein',
        ]);

        $this->assertFalse($result['fields']['material_not_required']);
        $this->assertStringContainsString('Moderationskarten', (string) $result['fields']['material_html']);
    }

    public function test_material_nicht_erforderlich_empty_defaults_to_false(): void
    {
        $result = $this->validator()->validate(['material' => '<p>Moderationskarten</p>']);

        $this->assertFalse($result['fields']['material_not_required']);
        $this->assertStringContainsString('Moderationskarten', (string) $result['fields']['material_html']);
    }

    public function test_invalid_material_nicht_erforderlich_value_is_an_error(): void
    {
        $result = $this->validator()->validate(['material_nicht_erforderlich' => 'vielleicht']);

        $this->assertArrayHasKey('material_nicht_erforderlich', $result['errors']);
    }
}
