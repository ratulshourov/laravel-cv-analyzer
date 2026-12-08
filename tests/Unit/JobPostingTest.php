<?php

namespace Tests\Unit;

use App\Models\JobPosting;
use PHPUnit\Framework\TestCase;

class JobPostingTest extends TestCase
{
    public function test_requirement_text_combines_all_relevant_fields(): void
    {
        $job = new JobPosting([
            'title' => 'Senior Laravel Developer',
            'seniority' => 'senior',
            'min_years' => 5,
            'description' => 'Build and maintain production APIs.',
            'required_skills' => ['PHP', 'Laravel'],
            'nice_to_have_skills' => ['Redis'],
        ]);

        $text = $job->requirementText();

        $this->assertStringContainsString('Senior Laravel Developer', $text);
        $this->assertStringContainsString('Minimum years of experience: 5', $text);
        $this->assertStringContainsString('PHP, Laravel', $text);
        $this->assertStringContainsString('Nice to have: Redis', $text);
    }
}
