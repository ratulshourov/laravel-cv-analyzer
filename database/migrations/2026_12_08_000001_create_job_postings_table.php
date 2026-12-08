<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('seniority')->default('mid');
            $table->unsignedTinyInteger('min_years')->default(0);
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->json('required_skills')->nullable();
            $table->json('nice_to_have_skills')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
