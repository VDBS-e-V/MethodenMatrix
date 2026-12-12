<?php

namespace Database\Factories;

use App\Modules\Methods\Models\Method;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Method> */
class MethodFactory extends Factory
{
    protected $model = Method::class;

    public function definition(): array
    {
        return [
            'created_by' => (string) $this->faker->uuid(),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['archived_at' => now()]);
    }
}
