<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CVChunk extends Model
{
    protected $table = 'cv_chunks';

    protected $fillable = [
        'candidate_cv_id',
        'section',
        'position',
        'content',
        'char_count',
        'qdrant_point_id',
    ];

    protected $casts = [
        'position' => 'integer',
        'char_count' => 'integer',
    ];

    public function candidateCV(): BelongsTo
    {
        return $this->belongsTo(CandidateCV::class, 'candidate_cv_id');
    }
}
