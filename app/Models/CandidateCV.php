<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CandidateCV extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SCORED = 'scored';
    public const STATUS_FAILED = 'failed';

    protected $table = 'candidate_cvs';

    protected $fillable = [
        'user_id',
        'job_posting_id',
        'candidate_name',
        'original_name',
        'path',
        'mime',
        'size',
        'extracted_text',
        'status',
        'error',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(CVChunk::class, 'candidate_cv_id')->orderBy('position');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(CVScore::class, 'candidate_cv_id');
    }

    public function score(): HasOne
    {
        return $this->hasOne(CVScore::class, 'candidate_cv_id')->latestOfMany();
    }

    public function isProcessing(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true);
    }
}
