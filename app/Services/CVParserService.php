<?php

namespace App\Services;

use RuntimeException;
use Smalot\PdfParser\Parser;
use ZipArchive;

class CVParserService
{
    public function extract(string $absolutePath, ?string $extension = null): string
    {
        if (! is_file($absolutePath)) {
            throw new RuntimeException("CV file not found: {$absolutePath}");
        }

        $extension = strtolower($extension ?? pathinfo($absolutePath, PATHINFO_EXTENSION));

        $text = match ($extension) {
            'pdf' => $this->extractPdf($absolutePath),
            'docx' => $this->extractDocx($absolutePath),
            'txt', 'md' => (string) file_get_contents($absolutePath),
            default => throw new RuntimeException("Unsupported CV format: {$extension}"),
        };

        $text = $this->normalize($text);

        if ($text === '') {
            throw new RuntimeException(
                'No readable text found. The document may be a scanned image PDF.'
            );
        }

        return $text;
    }

    private function extractPdf(string $path): string
    {
        $parser = new Parser;

        return $parser->parseFile($path)->getText();
    }

    private function extractDocx(string $path): string
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open DOCX file.');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('Invalid DOCX structure.');
        }

        $xml = str_replace(['</w:p>', '<w:br/>', '<w:tab/>'], ["\n", "\n", "\t"], $xml);
        $text = strip_tags($xml);

        return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }
}
