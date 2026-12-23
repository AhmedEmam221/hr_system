<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Track>
 */
class TrackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $name = $this->faker->unique()->word();
        $category = $this->faker->randomElement(['technical', 'operational', 'hr', 'management']);

        return [
            'name' => ucfirst($name) . ' Track',
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(),
            'category' => $category,
            'is_active' => true,
        ];
    }
}
