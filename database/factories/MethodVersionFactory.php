<?php

namespace Database\Factories;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<MethodVersion> */
class MethodVersionFactory extends Factory
{
    protected $model = MethodVersion::class;

    public function definition(): array
    {
        $createdBy = (string) $this->faker->uuid();

        return [
            'method_id' => Method::factory(),
            'status' => MethodVersion::STATUS_DRAFT,
            'title' => $this->faker->sentence(3),
            'material_html' => '<p>'.$this->faker->sentence().'</p>',
            'material_not_required' => false,
            'durchfuehrung_html' => '<p>'.$this->faker->paragraph().'</p>',
            'duration_min_minutes' => 15,
            'duration_max_minutes' => 30,
            'group_size_min' => 4,
            'group_size_max' => 12,
            'group_size_no_max' => false,
            'phase_id' => Phase::factory(),
            'created_by' => $createdBy,
            'updated_by' => $createdBy,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => MethodVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function historical(): static
    {
        return $this->state(fn () => [
            'status' => MethodVersion::STATUS_HISTORICAL,
            'published_at' => now()->subDays(10),
            'retire_at' => now()->addDays(50),
        ]);
    }

    public function expiredHistorical(): static
    {
        return $this->state(fn () => [
            'status' => MethodVersion::STATUS_HISTORICAL,
            'published_at' => now()->subDays(90),
            'retire_at' => now()->subDay(),
        ]);
    }

    public function locked(?string $by = null, ?string $token = null): static
    {
        return $this->state(fn () => [
            'locked_by' => $by ?? $this->faker->uuid(),
            'lock_token' => $token ?? (string) Str::uuid(),
            'locked_at' => now(),
            'lock_expires_at' => now()->addMinutes(MethodVersion::LOCK_TIMEOUT_MINUTES),
        ]);
    }
}
