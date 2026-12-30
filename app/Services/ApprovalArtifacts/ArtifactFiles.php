<?php

namespace App\Services\ApprovalArtifacts;

use App\Models\ApprovalArtifact;
use App\Models\DocumentAttachment;
use App\Services\Documents\DocumentWorkflow;
use App\Services\Documents\PrivateFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class ArtifactFiles
{
    public const FINAL_MAX = 50000000;

    /** Read exactly the official source bytes, optionally into a private per-attempt file. */
    public static function sourceHash(DocumentAttachment $file, ?string $destination = null): string
    {
        DocumentWorkflow::ensureStored($file);
        $in = Storage::disk('documents')->readStream($file->file_path);
        if (! is_resource($in)) { throw new ArtifactFailure('source_missing'); }
        $out = null;
        try {
            if ($destination !== null) {
                $out = fopen($destination, 'xb');
                if (! is_resource($out)) { throw new ArtifactFailure('storage_failed'); }
                @chmod($destination, 0600);
            }
            return self::digest($in, $file->file_size, PrivateFile::MAX_BYTES, $out, 'source_mismatch');
        } finally {
            if (is_resource($out)) { fclose($out); }
            fclose($in);
        }
    }

    private static function digest($in, int $expected, int $limit, $out = null, string $reason = 'unsafe_output'): string
    {
        if ($expected <= 0 || $expected > $limit) { throw new ArtifactFailure($reason); }
        $ctx = hash_init('sha256');
        $total = 0;
        while (! feof($in)) {
            $chunk = fread($in, 65536);
            if ($chunk === false || ($chunk === '' && ! feof($in))) { throw new ArtifactFailure($reason); }
            $total += strlen($chunk);
            if ($total > $expected || $total > $limit) { throw new ArtifactFailure($reason); }
            hash_update($ctx, $chunk);
            if (is_resource($out) && fwrite($out, $chunk) !== strlen($chunk)) {
                throw new ArtifactFailure('storage_failed');
            }
        }
        if ($total !== $expected) { throw new ArtifactFailure($reason); }
        return hash_final($ctx);
    }

    public static function validReady(ApprovalArtifact $artifact): bool
    {
        return $artifact->state === ApprovalArtifact::READY
            && is_string($artifact->private_path)
            && preg_match('~^'.(int) $artifact->id.'/[a-f0-9]{48}\.pdf$~D', $artifact->private_path) === 1
            && is_string($artifact->final_sha256) && preg_match('/^[a-f0-9]{64}$/D', $artifact->final_sha256) === 1
            && $artifact->final_size > 0 && $artifact->final_size <= self::FINAL_MAX
            && $artifact->generated_at !== null;
    }

    /** Return an already verified, rewound stream; no unverified response bytes. */
    public static function verifiedStream(ApprovalArtifact $artifact)
    {
        if (! self::validReady($artifact)) { throw new ArtifactFailure('unsafe_output'); }
        $stream = Storage::disk('approval-artifacts')->readStream($artifact->private_path);
        if (! is_resource($stream)) { throw new ArtifactFailure('storage_failed'); }
        try {
            if (fread($stream, 5) !== '%PDF-' || ! rewind($stream)
                || ! hash_equals($artifact->final_sha256, self::digest($stream, $artifact->final_size, self::FINAL_MAX))
                || ! rewind($stream)) { throw new ArtifactFailure('unsafe_output'); }
            return $stream;
        } catch (Throwable $e) {
            fclose($stream);
            throw $e;
        }
    }

    public static function outputInfo(string $path): array
    {
        clearstatcache(true, $path);
        if (! is_file($path) || is_link($path)) { throw new ArtifactFailure('unsafe_output'); }
        $size = filesize($path);
        if (! is_int($size) || $size < 10 || $size > self::FINAL_MAX) { throw new ArtifactFailure('unsafe_output'); }
        $stream = fopen($path, 'rb');
        if (! is_resource($stream)) { throw new ArtifactFailure('unsafe_output'); }
        try {
            if (fread($stream, 5) !== '%PDF-' || ! rewind($stream)) { throw new ArtifactFailure('unsafe_output'); }
            return ['size' => $size, 'sha256' => self::digest($stream, $size, self::FINAL_MAX)];
        } finally { fclose($stream); }
    }
}
