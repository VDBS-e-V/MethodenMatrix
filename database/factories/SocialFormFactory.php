<?php

namespace Database\Factories;

use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SocialForm> */
class SocialFormFactory extends Factory
{
    protected $model = SocialForm::class;

    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->word()),
        ];
    }
}
