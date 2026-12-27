<?php

namespace App\Services\Documents;

use DOMDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/** Bounded type/structure checks. Not an antivirus scanner. */
final class PrivateFile
{
    public const MAX_BYTES = 20000000;
    public const MIMES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    private static function invalid(): never
    {
        throw ValidationException::withMessages(['file' => 'Berkas harus PDF, DOCX, atau XLSX yang valid, maksimal 20 MB.']);
    }

    public static function inspect(UploadedFile $file): array
    {
        if (! $file->isValid() || ! is_int($file->getSize()) || $file->getSize() < 1 || $file->getSize() > self::MAX_BYTES) {
            self::invalid();
        }
        $original = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $original = preg_replace('/[\x00-\x1f\x7f]/u', '', $original);
        if (! is_string($original) || $original === '' || mb_strlen($original) > 255) { self::invalid(); }
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (! isset(self::MIMES[$ext])) { self::invalid(); }
        $path = $file->getRealPath();
        if (! is_string($path)) { self::invalid(); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($ext === 'pdf') {
            if ($mime !== self::MIMES[$ext] || file_get_contents($path, false, null, 0, 5) !== '%PDF-') { self::invalid(); }
        } else {
            if (! in_array($mime, [self::MIMES[$ext], 'application/zip', 'application/x-zip-compressed'], true)
                || file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") { self::invalid(); }
            self::office($path, $ext);
        }
        return ['extension' => $ext, 'mime' => self::MIMES[$ext], 'original' => $original, 'size' => $file->getSize()];
    }

    private static function xml(string $value): DOMDocument
    {
        if (strlen($value) > 1048576 || preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $value)) { self::invalid(); }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($value, LIBXML_NONET) || $doc->doctype !== null) { self::invalid(); }
        return $doc;
    }

    private static function office(string $path, string $ext): void
    {
        abort_unless(class_exists(ZipArchive::class) && class_exists(DOMDocument::class), 503);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) { self::invalid(); }
        try {
            if ($zip->numFiles < 3 || $zip->numFiles > 4096) { self::invalid(); }
            $seen = [];
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false) { self::invalid(); }
                $name = $stat['name'];
                $lower = strtolower($name);
                if ($name === '' || str_starts_with($name, '/') || str_contains($name, '\\')
                    || str_contains($name, ':') || preg_match('~(?:^|/)\.\.?(/|$)~', $name)
                    || preg_match('/[\x00-\x1f\x7f]/', $name) || isset($seen[$lower])
                    || (int) ($stat['encryption_method'] ?? 0) !== 0
                    || preg_match('~(?:vbaproject|vbaData|/embeddings/|/activex/)|\.(?:exe|dll|js|vbs|ps1|bin)$~i', $name)) { self::invalid(); }
                $seen[$lower] = true;
                $total += $stat['size'];
                if ($total > 200000000 || $stat['size'] > 100000000
                    || ($stat['size'] > 1048576 && $stat['size'] > max(1, $stat['comp_size']) * 200)) { self::invalid(); }
                if (str_ends_with($lower, '.rels')) {
                    if ($stat['size'] > 1048576) { self::invalid(); }
                    $rels = $zip->getFromIndex($i);
                    if (! is_string($rels)) { self::invalid(); }
                    foreach (self::xml($rels)->getElementsByTagNameNS('*', 'Relationship') as $rel) {
                        if (strtolower($rel->getAttribute('TargetMode')) === 'external') { self::invalid(); }
                    }
                }
            }
            $part = $ext === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
            if (! isset($seen[strtolower($part)], $seen['[content_types].xml'], $seen['_rels/.rels'])) { self::invalid(); }
            $types = $zip->statName('[Content_Types].xml');
            if ($types === false || $types['size'] > 1048576) { self::invalid(); }
            $xml = $zip->getFromName('[Content_Types].xml');
            if (! is_string($xml)) { self::invalid(); }
            $expected = $ext === 'docx'
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';
            $found = false;
            foreach (self::xml($xml)->getElementsByTagNameNS('*', 'Override') as $override) {
                $type = $override->getAttribute('ContentType');
                if (stripos($type, 'macroEnabled') !== false || stripos($type, 'vbaProject') !== false) { self::invalid(); }
                if ($override->getAttribute('PartName') === '/'.$part && $type === $expected) { $found = true; }
            }
            if (! $found || $zip->locateName($part) === false) { self::invalid(); }
        } finally { $zip->close(); }
    }
}
