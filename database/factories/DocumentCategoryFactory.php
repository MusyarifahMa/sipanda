<?php

namespace Database\Factories;

use App\Models\DocumentCategory;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DocumentCategory> */
class DocumentCategoryFactory extends Factory
{
    public function definition(): array
    {
        FixtureGuard::environment();
        return ['name' => 'Simulasi '.fake()->word(), 'description' => 'Data sintetis DB-03', 'is_active' => true];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
