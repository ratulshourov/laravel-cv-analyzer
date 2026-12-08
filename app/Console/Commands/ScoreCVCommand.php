<?php

namespace App\Console\Commands;

use App\Models\CandidateCV;
use App\Models\JobPosting;
use App\Services\ChunkingService;
use App\Services\CVParserService;
use App\Services\CVScoringService;
use Illuminate\Console\Command;
use Throwable;

class ScoreCVCommand extends Command
{
    protected $signature = 'cv:score
        {file : Path to a CV file (pdf, docx or txt)}
        {--job= : Existing job posting id}
        {--title=Laravel Developer : Job title when creating a new posting}
        {--name= : Candidate name override}';

    protected $description = 'Parse, index and score a CV against a job requirement';

    public function handle(
        CVParserService $parser,
        ChunkingService $chunker,
        CVScoringService $scoring,
    ): int {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $job = $this->option('job')
            ? JobPosting::findOrFail($this->option('job'))
            : JobPosting::create([
                'title' => $this->option('title'),
                'seniority' => 'senior',
                'min_years' => 4,
                'description' => 'Senior Laravel developer: PHP 8, Laravel, MySQL, REST APIs, queues, testing, Docker.',
                'required_skills' => ['PHP', 'Laravel', 'MySQL', 'REST API', 'Git'],
                'nice_to_have_skills' => ['Redis', 'Docker', 'PHPUnit', 'Livewire', 'Vue'],
            ]);

        $this->info("Job: {$job->title} (#{$job->id})");

        $cv = CandidateCV::create([
            'job_posting_id' => $job->id,
            'candidate_name' => $this->option('name') ?: pathinfo($file, PATHINFO_FILENAME),
            'original_name' => basename($file),
            'path' => $file,
            'size' => filesize($file),
            'status' => CandidateCV::STATUS_PENDING,
        ]);

        try {
            $text = $parser->extract($file);
            $cv->update(['extracted_text' => $text]);
            $this->line('  extracted: '.mb_strlen($text).' chars');

            $chunks = $scoring->index($cv, $chunker);
            $this->line("  indexed: {$chunks} chunks");

            $score = $scoring->score($cv->fresh(), $job);
            $cv->update(['status' => CandidateCV::STATUS_SCORED]);

            $this->newLine();
            $this->info("Score: {$score->overall_score}/100 ({$score->verdictLabel()})");
            $this->line('  took: '.number_format($score->duration_ms / 1000, 1).'s');

            foreach ($score->breakdown as $key => $row) {
                $this->line(sprintf('  %-22s %2d/%-2d  %s', $key, $row['score'], $row['max'], $row['reason']));
            }

            $this->newLine();
            $this->line('  matched: '.implode(', ', $score->matched_skills ?: ['—']));
            $this->line('  missing: '.implode(', ', $score->missing_skills ?: ['—']));

            return self::SUCCESS;
        } catch (Throwable $e) {
            $cv->update([
                'status' => CandidateCV::STATUS_FAILED,
                'error' => $e->getMessage(),
            ]);

            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
