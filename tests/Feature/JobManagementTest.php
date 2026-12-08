<?php

namespace Tests\Feature;

use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_index_renders(): void
    {
        $this->get('/jobs')
            ->assertOk()
            ->assertSee('Jobs');
    }

    public function test_a_job_can_be_created(): void
    {
        $response = $this->post('/jobs', [
            'title' => 'Backend Engineer',
            'seniority' => 'mid',
            'min_years' => 3,
            'description' => 'Build APIs.',
            'requirements' => 'PHP and Laravel.',
            'required_skills' => "PHP\nLaravel",
            'nice_to_have_skills' => 'Redis, Docker',
        ]);

        $response->assertRedirect();

        $job = JobPosting::firstOrFail();

        $this->assertSame('Backend Engineer', $job->title);
        $this->assertSame(['PHP', 'Laravel'], $job->required_skills);
        $this->assertSame(['Redis', 'Docker'], $job->nice_to_have_skills);
    }

    public function test_job_show_displays_the_job_title(): void
    {
        $job = JobPosting::factory()->create(['title' => 'AI Engineer']);

        $this->get("/jobs/{$job->id}")
            ->assertOk()
            ->assertSee('AI Engineer');
    }
}
