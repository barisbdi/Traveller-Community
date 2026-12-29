<?php

namespace Database\Factories;

use App\Models\Memory;
use App\Models\Province;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Memory> */
class MemoryFactory extends Factory
{
    protected $model = Memory::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'province_id' => fn () => Province::query()->inRandomOrder()->value('id'),
            'title' => fake()->sentence(3),
            'note' => fake()->paragraph(),
            'visited_at' => fake()->dateTimeBetween('-5 years')->format('Y-m-d'),
        ];
    }
}
