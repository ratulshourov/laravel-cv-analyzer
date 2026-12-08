<?php

namespace Tests\Unit;

use App\Services\CVParserService;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use ZipArchive;

class CVParserServiceTest extends TestCase
{
    public function test_it_extracts_text_from_a_docx_file(): void
    {
        $path = $this->tempPath('docx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('word/document.xml', '<w:document><w:p>Hello</w:p><w:p>World</w:p></w:document>');
        $zip->close();

        try {
            $text = (new CVParserService)->extract($path, 'docx');

            $this->assertSame("Hello\nWorld", $text);
        } finally {
            unlink($path);
        }
    }

    public function test_it_extracts_text_from_a_txt_file(): void
    {
        $path = $this->tempPath('txt');
        file_put_contents($path, "John Doe\nSoftware Engineer");

        try {
            $text = (new CVParserService)->extract($path, 'txt');

            $this->assertSame("John Doe\nSoftware Engineer", $text);
        } finally {
            unlink($path);
        }
    }

    public function test_it_rejects_unsupported_extensions(): void
    {
        $path = $this->tempPath('exe');
        file_put_contents($path, 'x');

        $this->expectException(RuntimeException::class);

        try {
            (new CVParserService)->extract($path, 'exe');
        } finally {
            unlink($path);
        }
    }

    private function tempPath(string $extension): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'cv_test_'.bin2hex(random_bytes(6)).'.'.$extension;
    }
}
