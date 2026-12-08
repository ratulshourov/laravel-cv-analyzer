<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cv_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_cv_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('overall_score')->default(0);
            $table->string('verdict')->default('weak_match');
            $table->json('breakdown')->nullable();
            $table->json('matched_skills')->nullable();
            $table->json('missing_skills')->nullable();
            $table->json('strengths')->nullable();
            $table->json('gaps')->nullable();
            $table->json('recommendations')->nullable();
            $table->longText('raw_response')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();

            $table->unique(['candidate_cv_id', 'job_posting_id']);
            $table->index(['job_posting_id', 'overall_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_scores');
    }
};
