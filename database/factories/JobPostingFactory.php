<?php

namespace Database\Factories;

use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Factories\Factory;

class JobPostingFactory extends Factory
{
    protected $model = JobPosting::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->jobTitle(),
            'seniority' => $this->faker->randomElement(['junior', 'mid', 'senior', 'lead']),
            'min_years' => $this->faker->numberBetween(0, 10),
            'description' => $this->faker->paragraph(),
            'requirements' => $this->faker->paragraph(),
            'required_skills' => $this->faker->randomElements(['PHP', 'Laravel', 'MySQL', 'Docker', 'Redis', 'AWS'], 3),
            'nice_to_have_skills' => $this->faker->randomElements(['Vue.js', 'Python', 'Kubernetes'], 1),
        ];
    }
}
