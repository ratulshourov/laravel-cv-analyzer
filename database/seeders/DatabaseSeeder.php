<?php

namespace Database\Seeders;

use App\Models\JobPosting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            [
                'title' => 'Senior Laravel Developer',
                'seniority' => 'senior',
                'min_years' => 5,
                'description' => 'Design and maintain production Laravel APIs, integrate third-party services, and mentor a small backend team.',
                'requirements' => "Strong PHP 8 and Laravel experience.\nProficient with MySQL, Redis and queue-driven systems.\nComfortable with Docker and CI/CD pipelines.\nWrite clean, tested code.",
                'required_skills' => ['PHP', 'Laravel', 'MySQL', 'Redis', 'REST APIs', 'Docker'],
                'nice_to_have_skills' => ['Vue.js', 'AWS', 'PestPHP'],
            ],
            [
                'title' => 'AI / ML Engineer (RAG)',
                'seniority' => 'mid',
                'min_years' => 3,
                'description' => 'Build retrieval-augmented generation pipelines, evaluate embeddings, and ship LLM-powered features to production.',
                'requirements' => "Experience with vector databases (Qdrant, Pinecone, etc.).\nStrong Python or PHP background.\nUnderstand embeddings, chunking, and prompt engineering.",
                'required_skills' => ['Python', 'RAG', 'Vector Databases', 'Embeddings', 'LLMs'],
                'nice_to_have_skills' => ['Qdrant', 'Ollama', 'LangChain'],
            ],
        ];

        foreach ($jobs as $job) {
            JobPosting::firstOrCreate(['title' => $job['title']], $job);
        }
    }
}
