<?php

namespace Tests\Unit;

use App\Enums\AssetType;
use App\Exceptions\InvalidUploadException;
use App\Services\UploadValidator;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UploadValidatorTest extends TestCase
{
    public function test_accepts_valid_png_pdf_and_markdown_and_sanitizes_filenames(): void
    {
        $validator = new UploadValidator;

        $png = UploadedFile::fake()->image('../../../poster final (1).png', 64, 64);
        $validatedPng = $validator->validate($png);

        $this->assertSame('image/png', $validatedPng->mimeType);
        $this->assertSame('png', $validatedPng->extension);
        $this->assertSame(AssetType::Image, $validatedPng->detectedAssetType);
        $this->assertSame('poster-final-1.png', $validatedPng->sanitizedFilename);
        $this->assertSame(64, strlen($validatedPng->checksumSha256));

        $pdfPath = tempnam(sys_get_temp_dir(), 'nk_pdf_');
        $this->assertIsString($pdfPath);
        file_put_contents($pdfPath, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        $pdf = new UploadedFile($pdfPath, 'brand-guide.pdf', 'application/pdf', null, true);

        $validatedPdf = $validator->validate($pdf);
        $this->assertSame('application/pdf', $validatedPdf->mimeType);
        $this->assertSame(AssetType::Document, $validatedPdf->detectedAssetType);
        @unlink($pdfPath);

        $mdPath = tempnam(sys_get_temp_dir(), 'nk_md_');
        $this->assertIsString($mdPath);
        file_put_contents($mdPath, "# Launch Brief\nClean markdown reference.\n");
        $md = new UploadedFile($mdPath, 'launch-brief.md', 'text/markdown', null, true);

        $validatedMd = $validator->validate($md);
        $this->assertSame('text/markdown', $validatedMd->mimeType);
        $this->assertSame(AssetType::Reference, $validatedMd->detectedAssetType);
        @unlink($mdPath);
    }

    public function test_rejects_php_payload_spoofed_as_png(): void
    {
        $validator = new UploadValidator;
        $spoofed = UploadedFile::fake()->createWithContent('evil.png', '<?php echo "not-an-image"; ?>');

        $this->expectException(InvalidUploadException::class);
        $validator->validate($spoofed);
    }

    public function test_rejects_svg_and_html_script_uploads(): void
    {
        $validator = new UploadValidator;

        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>');

        try {
            $validator->validate($svg);
            $this->fail('Expected SVG upload to be rejected.');
        } catch (InvalidUploadException) {
            $this->addToAssertionCount(1);
        }

        $spoofedTxt = UploadedFile::fake()->createWithContent('notes.txt', '<html><script>alert(document.cookie)</script></html>');

        $this->expectException(InvalidUploadException::class);
        $validator->validate($spoofedTxt);
    }

    public function test_rejects_executable_binary_spoofed_with_allowed_extension(): void
    {
        $validator = new UploadValidator;
        $exeAsPdf = UploadedFile::fake()->createWithContent('invoice.pdf', "MZ\x90\x00\x03\x00\x00\x00\x04\x00");

        $this->expectException(InvalidUploadException::class);
        $validator->validate($exeAsPdf);
    }

    public function test_rejects_empty_files(): void
    {
        $validator = new UploadValidator;
        $empty = UploadedFile::fake()->createWithContent('empty.txt', '');

        $this->expectException(InvalidUploadException::class);
        $validator->validate($empty);
    }
}
