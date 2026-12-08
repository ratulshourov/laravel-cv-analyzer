<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cv_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_cv_id')->constrained()->cascadeOnDelete();
            $table->string('section')->default('general');
            $table->unsignedInteger('position')->default(0);
            $table->text('content');
            $table->unsignedInteger('char_count')->default(0);
            $table->uuid('qdrant_point_id')->nullable();
            $table->timestamps();

            $table->index(['candidate_cv_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_chunks');
    }
};
