<?php

namespace Database\Factories;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MethodVersionAttachment> */
class MethodVersionAttachmentFactory extends Factory
{
    protected $model = MethodVersionAttachment::class;

    public function definition(): array
    {
        $uuid = (string) Str::uuid();

        return [
            'method_version_id' => MethodVersion::factory(),
            'display_name' => $this->faker->words(2, true),
            'original_filename' => $uuid.'.pdf',
            'stored_path' => 'test-anhaenge/'.$uuid.'.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => $this->faker->numberBetween(1000, 500000),
            'position' => 0,
            'uploaded_by' => (string) $this->faker->uuid(),
        ];
    }
}
