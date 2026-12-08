<?php

namespace Tests\Unit;

use App\Services\ChunkingService;
use PHPUnit\Framework\TestCase;

class ChunkingServiceTest extends TestCase
{
    public function test_it_tags_sections_from_common_cv_headings(): void
    {
        $text = "Summary\nSeasoned backend engineer.\n\nSkills\nPHP, Laravel, MySQL\n\nExperience\nBuilt REST APIs at scale.";

        $sections = (new ChunkingService)->splitSections($text);

        $this->assertArrayHasKey('summary', $sections);
        $this->assertArrayHasKey('skills', $sections);
        $this->assertArrayHasKey('experience', $sections);
        $this->assertStringContainsString('PHP, Laravel', $sections['skills']);
    }

    public function test_it_respects_the_chunk_size_limit(): void
    {
        $text = str_repeat('word ', 500);

        $chunks = (new ChunkingService)->chunk($text, 1000, 100);

        $this->assertNotEmpty($chunks);

        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(1000, mb_strlen($chunk['content']));
        }
    }

    public function test_short_text_returns_a_single_general_chunk(): void
    {
        $chunks = (new ChunkingService)->chunk('A short CV.', 1000, 100);

        $this->assertCount(1, $chunks);
        $this->assertSame('general', $chunks[0]['section']);
        $this->assertSame('A short CV.', $chunks[0]['content']);
    }
}
