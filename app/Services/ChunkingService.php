<?php

namespace App\Services;

class ChunkingService
{
    private const SECTION_PATTERNS = [
        'summary' => '/^(profile|summary|objective|about me|professional summary)\s*:?\s*$/im',
        'skills' => '/^(skills|technical skills|core competencies|technologies|tech stack)\s*:?\s*$/im',
        'experience' => '/^(experience|work experience|employment|professional experience|work history)\s*:?\s*$/im',
        'education' => '/^(education|academic|qualifications)\s*:?\s*$/im',
        'projects' => '/^(projects|portfolio|selected projects)\s*:?\s*$/im',
        'certifications' => '/^(certifications|certificates|licenses)\s*:?\s*$/im',
        'languages' => '/^(languages)\s*:?\s*$/im',
        'general' => '/^(contact|personal information|references)\s*:?\s*$/im',
    ];

    /**
     * Split CV text into section-tagged, overlapping chunks.
     *
     * @return array<int, array{section: string, content: string}>
     */
    public function chunk(string $text, ?int $size = null, ?int $overlap = null): array
    {
        $size = $size ?? (int) config('scoring.chunk_size', 1000);
        $overlap = $overlap ?? (int) config('scoring.chunk_overlap', 150);
        $size = max(200, $size);
        $overlap = max(0, min($overlap, (int) floor($size / 2)));

        $sections = $this->splitSections($text);
        $chunks = [];

        foreach ($sections as $section => $content) {
            foreach ($this->windows($content, $size, $overlap) as $window) {
                $chunks[] = [
                    'section' => $section,
                    'content' => $window,
                ];
            }
        }

        return $chunks === []
            ? [['section' => 'general', 'content' => trim($text)]]
            : $chunks;
    }

    /**
     * @return array<string, string>
     */
    public function splitSections(string $text): array
    {
        $lines = preg_split('/\n/', $text) ?: [];
        $sections = [];
        $current = 'general';
        $buffer = [];

        foreach ($lines as $line) {
            $detected = $this->detectHeading($line);

            if ($detected !== null) {
                $this->flush($sections, $current, $buffer);
                $current = $detected;
                $buffer = [];

                continue;
            }

            $buffer[] = $line;
        }

        $this->flush($sections, $current, $buffer);

        return array_filter($sections, fn (string $content) => trim($content) !== '');
    }

    private function detectHeading(string $line): ?string
    {
        $clean = trim($line);

        if ($clean === '' || mb_strlen($clean) > 45) {
            return null;
        }

        foreach (self::SECTION_PATTERNS as $section => $pattern) {
            if (preg_match($pattern, $clean) === 1) {
                return $section;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $sections
     * @param  array<int, string>  $buffer
     */
    private function flush(array &$sections, string $section, array $buffer): void
    {
        $content = trim(implode("\n", $buffer));

        if ($content === '') {
            return;
        }

        $sections[$section] = isset($sections[$section])
            ? $sections[$section]."\n\n".$content
            : $content;
    }

    /**
     * @return array<int, string>
     */
    private function windows(string $text, int $size, int $overlap): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        if (mb_strlen($text) <= $size) {
            return [$text];
        }

        $windows = [];
        $length = mb_strlen($text);
        $start = 0;

        while ($start < $length) {
            $piece = mb_substr($text, $start, $size);

            // Prefer ending on a line/word boundary near the window edge.
            if ($start + $size < $length) {
                $break = mb_strrpos($piece, "\n");
                if ($break === false || $break < (int) ($size * 0.6)) {
                    $break = mb_strrpos($piece, ' ');
                }
                if ($break !== false && $break > (int) ($size * 0.4)) {
                    $piece = mb_substr($piece, 0, $break);
                }
            }

            $windows[] = trim($piece);
            $advance = max(1, mb_strlen($piece) - $overlap);
            $start += $advance;
        }

        return $windows;
    }
}
