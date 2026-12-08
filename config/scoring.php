<?php

return [

    'chunk_size' => (int) env('SCORING_CHUNK_SIZE', 1000),

    'chunk_overlap' => (int) env('SCORING_CHUNK_OVERLAP', 150),

    'top_k' => (int) env('SCORING_TOP_K', 8),

    'max_cv_chars' => (int) env('SCORING_MAX_CV_CHARS', 24000),

    'embedding_dimensions' => (int) env('EMBEDDING_DIMENSIONS', 768),

    'weights' => [
        'skills_match' => 30,
        'relevant_experience' => 25,
        'project_impact' => 15,
        'seniority_scope' => 10,
        'education' => 10,
        'cv_quality' => 10,
    ],

    'verdicts' => [
        'strong_match' => 80,
        'match' => 65,
        'weak_match' => 45,
    ],

    'allowed_extensions' => ['pdf', 'docx', 'txt'],

    'max_upload_kb' => (int) env('CV_MAX_UPLOAD_KB', 10240),

];
