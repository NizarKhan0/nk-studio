<?php

namespace App\Services;

use App\Data\ValidatedUpload;
use App\Enums\AssetType;
use App\Exceptions\InvalidUploadException;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Validates reference uploads using magic-byte MIME sniffing, content inspection and strict allowlists.
 *
 * Never trusts client-supplied MIME types or extensions. Explicitly rejects SVG, HTML, JS, PHP,
 * shell scripts, and executable binaries to neutralize upload-spoofing and stored-XSS attacks (SECURITY).
 */
class UploadValidator
{
    public const int MAX_SIZE_BYTES = 10 * 1024 * 1024; // 10 MB

    /**
     * Allowed magic-byte MIME types mapped to permitted lowercase extensions.
     *
     * @var array<string, list<string>>
     */
    private const array ALLOWED_MIME_EXTENSIONS = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
        'application/pdf' => ['pdf'],
        'text/plain' => ['txt', 'md'],
        'text/markdown' => ['md', 'txt'],
    ];

    /**
     * Extensions that are unconditionally rejected regardless of content.
     *
     * @var list<string>
     */
    private const array FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'html', 'htm', 'xhtml', 'svg', 'svgz', 'xml',
        'js', 'mjs', 'cjs', 'ts', 'jsx', 'tsx',
        'exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'ps1', 'sh', 'bash', 'vbs', 'jar', 'py', 'rb', 'pl',
    ];

    public function validate(UploadedFile $file): ValidatedUpload
    {
        if (! $file->isValid()) {
            throw new InvalidUploadException('The uploaded file is incomplete or invalid.');
        }

        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidUploadException('Unable to read uploaded file.');
        }

        $sizeBytes = filesize($realPath);

        if ($sizeBytes === false || $sizeBytes <= 0) {
            throw new InvalidUploadException('Uploaded file cannot be empty.');
        }

        if ($sizeBytes > self::MAX_SIZE_BYTES) {
            throw new InvalidUploadException('Uploaded file exceeds the 10 MB size limit.');
        }

        $rawExtension = strtolower((string) pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));

        if ($rawExtension === '' || in_array($rawExtension, self::FORBIDDEN_EXTENSIONS, true)) {
            throw new InvalidUploadException('This file type is not permitted.');
        }

        $bytes = $file->get();

        if (! is_string($bytes) || $bytes === '') {
            throw new InvalidUploadException('Unable to inspect uploaded file bytes.');
        }

        $this->rejectDangerousSignatures($bytes);

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->buffer($bytes);

        if (! is_string($detectedMime) || $detectedMime === '') {
            throw new InvalidUploadException('Unable to verify file MIME type.');
        }

        // Normalize markdown files detected as text/plain when extension is .md.
        if ($detectedMime === 'text/plain' && $rawExtension === 'md') {
            $detectedMime = 'text/markdown';
        }

        if (! array_key_exists($detectedMime, self::ALLOWED_MIME_EXTENSIONS)) {
            throw new InvalidUploadException("Unsupported or disguised file content detected ({$detectedMime}).");
        }

        $allowedExtensions = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];

        if (! in_array($rawExtension, $allowedExtensions, true)) {
            throw new InvalidUploadException('File extension does not match actual file content.');
        }

        $this->verifyContentStructure($bytes, $detectedMime);

        $canonicalExt = $rawExtension === 'jpeg' ? 'jpg' : $rawExtension;

        return new ValidatedUpload(
            mimeType: $detectedMime,
            extension: $canonicalExt,
            sanitizedFilename: $this->sanitizeFilename($file->getClientOriginalName(), $canonicalExt),
            sizeBytes: $sizeBytes,
            checksumSha256: hash('sha256', $bytes),
            detectedAssetType: $this->mapAssetType($detectedMime),
        );
    }

    /**
     * Reject executable headers, PHP tags, SVG documents, and active HTML/JS payloads.
     */
    private function rejectDangerousSignatures(string $bytes): void
    {
        $prefix = substr($bytes, 0, 16);

        // Windows PE (MZ), Linux ELF, Mach-O, Java class, or POSIX shebang scripts.
        $binaryMagicPrefixes = [
            'MZ',
            "\x7FELF",
            "\xCA\xFE\xBA\xBE",
            "\xFE\xED\xFA\xCE",
            "\xFE\xED\xFA\xCF",
            "\xCF\xFA\xED\xFE",
            "\xCE\xFA\xED\xFE",
            '#!/',
            '#! /',
        ];

        foreach ($binaryMagicPrefixes as $magic) {
            if (str_starts_with($prefix, $magic)) {
                throw new InvalidUploadException('Executable or script files are rejected.');
            }
        }

        $headSample = strtolower(substr($bytes, 0, 8192));

        foreach (['<?php', '<?=', '<script', '<svg', '<!doctype html', '<html', '<iframe', '<object', '<embed'] as $pattern) {
            if (str_contains($headSample, $pattern)) {
                throw new InvalidUploadException('Active markup or script payloads are not permitted.');
            }
        }
    }

    /**
     * Perform format-specific verification beyond finfo to defeat polyglot or spoofed files.
     */
    private function verifyContentStructure(string $bytes, string $mime): void
    {
        if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $imageInfo = @getimagesizefromstring($bytes);

            if ($imageInfo === false) {
                throw new InvalidUploadException('Image file could not be verified as a valid raster image.');
            }

            $expectedType = match ($mime) {
                'image/png' => IMAGETYPE_PNG,
                'image/jpeg' => IMAGETYPE_JPEG,
                'image/webp' => IMAGETYPE_WEBP,
            };

            if ($imageInfo[2] !== $expectedType) {
                throw new InvalidUploadException('Image binary format does not match detected MIME type.');
            }

            return;
        }

        if ($mime === 'application/pdf') {
            if (! str_starts_with($bytes, '%PDF-')) {
                throw new InvalidUploadException('Invalid PDF header.');
            }

            return;
        }

        // Plain text / Markdown must be valid UTF-8 without NUL bytes.
        if (str_contains($bytes, "\0") || ! mb_check_encoding($bytes, 'UTF-8')) {
            throw new InvalidUploadException('Text reference files must be valid UTF-8.');
        }
    }

    private function sanitizeFilename(string $originalName, string $canonicalExt): string
    {
        $base = pathinfo(basename(str_replace('\\', '/', $originalName)), PATHINFO_FILENAME);
        $cleanBase = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
        $cleanBase = trim($cleanBase, '.-_');

        if ($cleanBase === '') {
            $cleanBase = 'reference';
        }

        $cleanBase = Str::limit($cleanBase, 120, '');

        return "{$cleanBase}.{$canonicalExt}";
    }

    private function mapAssetType(string $mime): AssetType
    {
        if (str_starts_with($mime, 'image/')) {
            return AssetType::Image;
        }

        if ($mime === 'application/pdf') {
            return AssetType::Document;
        }

        return AssetType::Reference;
    }
}
