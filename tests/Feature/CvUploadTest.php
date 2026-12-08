<?php

namespace Tests\Feature;

use App\Jobs\ProcessCVJob;
use App\Models\JobPosting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_upload_requires_a_job_and_a_file(): void
    {
        $this->post('/cvs', [])
            ->assertSessionHasErrors(['job_posting_id', 'files']);
    }

    public function test_cv_upload_queues_a_processing_job(): void
    {
        Storage::fake('local');
        Queue::fake();

        $job = JobPosting::factory()->create();

        $response = $this->post('/cvs', [
            'job_posting_id' => $job->id,
            'candidate_name' => 'Jane Doe',
            'files' => [
                UploadedFile::fake()->createWithContent('cv.txt', "Jane Doe\nPHP Developer"),
            ],
        ]);

        $response->assertRedirect(route('cvs.index', ['job' => $job->id]));

        $this->assertDatabaseHas('candidate_cvs', ['candidate_name' => 'Jane Doe']);
        Queue::assertPushed(ProcessCVJob::class, 1);
    }
}
