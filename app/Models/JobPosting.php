<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'seniority',
        'min_years',
        'description',
        'requirements',
        'required_skills',
        'nice_to_have_skills',
    ];

    protected $casts = [
        'required_skills' => 'array',
        'nice_to_have_skills' => 'array',
        'min_years' => 'integer',
    ];

    public function cvs(): HasMany
    {
        return $this->hasMany(CandidateCV::class, 'job_posting_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(CVScore::class, 'job_posting_id');
    }

    public function requirementText(): string
    {
        $lines = [
            "Role: {$this->title}",
            "Seniority: {$this->seniority}",
            "Minimum years of experience: {$this->min_years}",
            '',
            $this->description,
        ];

        if ($this->requirements) {
            $lines[] = '';
            $lines[] = 'Requirements:';
            $lines[] = $this->requirements;
        }

        if (! empty($this->required_skills)) {
            $lines[] = '';
            $lines[] = 'Required skills: '.implode(', ', $this->required_skills);
        }

        if (! empty($this->nice_to_have_skills)) {
            $lines[] = 'Nice to have: '.implode(', ', $this->nice_to_have_skills);
        }

        return trim(implode("\n", $lines));
    }
}
