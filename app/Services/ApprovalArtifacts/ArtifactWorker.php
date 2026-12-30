<?php

namespace App\Services\ApprovalArtifacts;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\ApprovalArtifact;
use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class ArtifactWorker
{
    private const MAX_ATTEMPTS = 3;
    private const LEASE_SECONDS = 300;

    public function __construct(private readonly ArtifactRenderer $renderer) {}

    /** Called only by a trusted console worker, never from a web request. */
    public function runOne(): bool
    {
        $this->renderer->assertConfigured(); // Disabled/misconfigured must not consume attempts.
        $artifact = $this->claim();
        if (! $artifact) { return false; }
        $directory = null;
        $path = null;
        try {
            $history = $artifact->history()->firstOrFail();
            $document = Document::query()->findOrFail($history->document_id);
            $file = $history->attachment()->firstOrFail();
            $snapshot = $history->metadata_snapshot;
            $submission = $document->latestSubmittedHistory()->first();
            if ($document->status !== DocumentStatus::Approved || $history->action !== ApprovalAction::Approve
                || $history->new_status !== DocumentStatus::Approved
                || ! in_array($history->actor_role_snapshot, [UserRole::Administrator, UserRole::KepalaCabang], true)
                || ! $submission || $submission->id >= $history->id
                || $submission->attachment_id !== $file->id || $file->document_id !== $document->id
                || ! is_array($snapshot) || $snapshot != $submission->metadata_snapshot
                || $document->approvalHistories()->where('action', ApprovalAction::Approve->value)->count() !== 1) {
                throw new ArtifactFailure('invalid_approval');
            }
            $ext = array_search($file->mime_type, \App\Services\Documents\PrivateFile::MIMES, true);
            if (! is_string($ext)) { throw new ArtifactFailure('invalid_approval'); }
            $root = storage_path('app/private/approval-work');
            File::ensureDirectoryExists($root, 0700, true);
            if (is_link($root)) { throw new ArtifactFailure('storage_failed'); }
            $attempt = $root.DIRECTORY_SEPARATOR.$artifact->lease_token;
            if (! mkdir($attempt, 0700)) { throw new ArtifactFailure('storage_failed'); }
            $directory = $attempt;
            try { $source = ArtifactFiles::sourceHash($file, $directory.'/input.'.$ext); }
            catch (Throwable $e) { throw new ArtifactFailure('source_missing'); }
            if (! hash_equals($artifact->source_sha256, $source)) { throw new ArtifactFailure('source_mismatch'); }
            $manifest = [
                'extension' => $ext, 'source_sha256' => $source,
                'title' => (string) ($snapshot['title'] ?? ''),
                'number' => (string) ($snapshot['document_number'] ?? ''),
                'version' => (int) $file->version,
                'actor' => $history->actor_name_snapshot, 'role' => $history->actor_role_snapshot->label(),
                'approved_at' => $history->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
                'reference' => $artifact->verification_id, 'verification_url' => $this->verificationUrl($artifact),
            ];
            $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($directory.'/manifest.json', $json, LOCK_EX) !== strlen($json)) {
                throw new ArtifactFailure('storage_failed');
            }
            $this->renderer->render($directory);
            $output = $directory.'/final.pdf';
            $info = ArtifactFiles::outputInfo($output);
            $target = $artifact->id.'/'.$artifact->lease_token.'.pdf';
            $disk = Storage::disk('approval-artifacts');
            if ($disk->exists($target)) { throw new ArtifactFailure('storage_failed'); }
            $stream = fopen($output, 'rb');
            if (! is_resource($stream)) { throw new ArtifactFailure('storage_failed'); }
            $path = $target; // only clean a path allocated by this attempt
            try {
                if (! $disk->put($path, $stream, ['visibility' => 'private'])) { throw new ArtifactFailure('storage_failed'); }
            } finally { fclose($stream); }
            // Read-back verification before publishing a ready row.
            $candidate = clone $artifact;
            $candidate->forceFill(['state' => ApprovalArtifact::READY, 'private_path' => $path,
                'final_sha256' => $info['sha256'], 'final_size' => $info['size'], 'generated_at' => now()]);
            fclose(ArtifactFiles::verifiedStream($candidate));
            DB::transaction(function () use ($artifact, $document, $path, $info): void {
                $current = ApprovalArtifact::query()->whereKey($artifact->id)->lockForUpdate()->firstOrFail();
                if (! $this->owns($current, $artifact) || $current->lease_until <= now()) {
                    throw new ArtifactFailure('lease_expired');
                }
                $this->save($current, ['state' => ApprovalArtifact::READY, 'private_path' => $path,
                    'final_sha256' => $info['sha256'], 'final_size' => $info['size'], 'generated_at' => now(),
                    'lease_token' => null, 'lease_until' => null, 'next_attempt_at' => null, 'failure_code' => null]);
                $this->audit($document->id, ActivityType::ApprovalArtifactReady, 'PDF final siap.');
            });
        } catch (Throwable $error) {
            $reason = $error instanceof ArtifactFailure && in_array($error->reason, ArtifactFailure::CODES, true)
                ? $error->reason : 'internal_error';
            $this->fail($artifact, $reason);
        } finally {
            // On unknown commit outcome, do not delete a potentially published file.
            if ($path !== null) {
                try {
                    if (! ApprovalArtifact::query()->where('private_path', $path)->exists()) {
                        Storage::disk('approval-artifacts')->delete($path);
                    }
                } catch (Throwable) { /* retain privately for reconciliation */ }
            }
            if ($directory !== null) {
                try { File::deleteDirectory($directory); } catch (Throwable) { /* private scratch; manual reconciliation */ }
            }
        }
        return true;
    }

    private function verificationUrl(ApprovalArtifact $artifact): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ! in_array($parts['scheme'], ['http','https'], true)
            || ($parts['scheme'] === 'http' && (! app()->environment('local','testing')
                || ! in_array($parts['host'], ['localhost','127.0.0.1','[::1]'], true)))) {
            throw new ArtifactFailure('render_failed');
        }
        $url = $base.'/approval-verification/'.$artifact->verification_id;
        if (strlen($url) > 512 || preg_match('/[\x00-\x20\x7f]/', $url)) { throw new ArtifactFailure('render_failed'); }
        return $url;
    }

    private function claim(): ?ApprovalArtifact
    {
        return DB::transaction(function (): ?ApprovalArtifact {
            $current = ApprovalArtifact::query()->where(function ($scope): void {
                $scope->where(function ($pending): void {
                    $pending->where('state', ApprovalArtifact::PENDING)->where('next_attempt_at', '<=', now());
                })->orWhere(function ($expired): void {
                    $expired->where('state', ApprovalArtifact::PROCESSING)->where('lease_until', '<=', now());
                });
            })->orderBy('id')->lockForUpdate()->first();
            if (! $current) { return null; }
            if ($current->attempt_count >= self::MAX_ATTEMPTS) {
                $this->save($current, ['state' => ApprovalArtifact::FAILED, 'failure_code' => 'lease_expired',
                    'lease_token' => null, 'lease_until' => null, 'next_attempt_at' => null]);
                $this->audit($current->history()->firstOrFail()->document_id, ActivityType::ApprovalArtifactFailed, 'Batas percobaan PDF final tercapai.');
                return null;
            }
            $this->save($current, ['state' => ApprovalArtifact::PROCESSING, 'lease_token' => bin2hex(random_bytes(24)),
                'lease_until' => now()->addSeconds(self::LEASE_SECONDS), 'next_attempt_at' => null,
                'attempt_count' => $current->attempt_count + 1, 'failure_code' => null]);
            return $current;
        });
    }

    private function owns(ApprovalArtifact $current, ApprovalArtifact $claim): bool
    {
        return $current->state === ApprovalArtifact::PROCESSING
            && is_string($current->lease_token) && is_string($claim->lease_token)
            && hash_equals($current->lease_token, $claim->lease_token);
    }

    private function fail(ApprovalArtifact $claim, string $reason): void
    {
        DB::transaction(function () use ($claim, $reason): void {
            $current = ApprovalArtifact::query()->whereKey($claim->id)->lockForUpdate()->firstOrFail();
            if (! $this->owns($current, $claim)) { return; }
            $retry = $current->attempt_count < self::MAX_ATTEMPTS;
            $this->save($current, ['state' => $retry ? ApprovalArtifact::PENDING : ApprovalArtifact::FAILED,
                'failure_code' => $reason, 'lease_token' => null, 'lease_until' => null,
                'next_attempt_at' => $retry ? now()->addSeconds(30 * $current->attempt_count) : null]);
            $this->audit($current->history()->firstOrFail()->document_id, ActivityType::ApprovalArtifactFailed,
                'Pembuatan PDF final gagal ('.$reason.').');
        });
    }

    /** Explicit trusted-operator retry, never rewrites ready output or approval. */
    public function retry(string $reference): bool
    {
        $this->renderer->assertConfigured();
        if (! preg_match('/^[a-f0-9]{48}$/D', $reference)) { return false; }
        return DB::transaction(function () use ($reference): bool {
            $current = ApprovalArtifact::query()->where('verification_id', $reference)->lockForUpdate()->first();
            if (! $current || $current->state !== ApprovalArtifact::FAILED) { return false; }
            $this->save($current, ['state' => ApprovalArtifact::PENDING, 'attempt_count' => 0, 'failure_code' => null,
                'lease_token' => null, 'lease_until' => null, 'next_attempt_at' => now()]);
            $this->audit($current->history()->firstOrFail()->document_id, ActivityType::ApprovalArtifactRetry, 'PDF final dijadwalkan ulang oleh operator.');
            return true;
        });
    }

    private function save(ApprovalArtifact $artifact, array $values): void
    {
        if (! $artifact->forceFill($values)->saveOrFail()) { throw new RuntimeException('Artifact update cancelled.'); }
    }

    private function audit(int $documentId, ActivityType $type, string $message): void
    {
        $log = new ActivityLog;
        if (! $log->forceFill(['document_id' => $documentId, 'activity' => $type, 'description' => $message,
            'user_id' => null, 'actor_name_snapshot' => null, 'actor_role_snapshot' => null])->saveOrFail()) {
            throw new RuntimeException('Artifact audit cancelled.');
        }
    }
}
