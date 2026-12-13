<?php

namespace Database\Factories;

use App\Modules\ReferenceData\Models\Phase;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Phase> */
class PhaseFactory extends Factory
{
    protected $model = Phase::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->word()),
            'sort_order' => 0,
        ];
    }
}
