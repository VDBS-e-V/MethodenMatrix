<?php

namespace Database\Factories;

use App\Modules\ReferenceData\Models\WorkshopSeries;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WorkshopSeries> */
class WorkshopSeriesFactory extends Factory
{
    protected $model = WorkshopSeries::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->words(2, true)),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}
