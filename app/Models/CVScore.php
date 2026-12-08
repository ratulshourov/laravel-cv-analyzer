<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CVScore extends Model
{
    protected $table = 'cv_scores';

    protected $fillable = [
        'candidate_cv_id',
        'job_posting_id',
        'overall_score',
        'verdict',
        'breakdown',
        'matched_skills',
        'missing_skills',
        'strengths',
        'gaps',
        'recommendations',
        'raw_response',
        'model',
        'duration_ms',
    ];

    protected $casts = [
        'overall_score' => 'integer',
        'breakdown' => 'array',
        'matched_skills' => 'array',
        'missing_skills' => 'array',
        'strengths' => 'array',
        'gaps' => 'array',
        'recommendations' => 'array',
        'duration_ms' => 'integer',
    ];

    public function candidateCV(): BelongsTo
    {
        return $this->belongsTo(CandidateCV::class, 'candidate_cv_id');
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }

    public function verdictLabel(): string
    {
        return match ($this->verdict) {
            'strong_match' => 'Strong match',
            'match' => 'Match',
            'weak_match' => 'Weak match',
            'reject' => 'Not a match',
            default => ucfirst((string) $this->verdict),
        };
    }

    public function verdictColor(): string
    {
        return match ($this->verdict) {
            'strong_match' => 'emerald',
            'match' => 'sky',
            'weak_match' => 'amber',
            default => 'rose',
        };
    }
}
