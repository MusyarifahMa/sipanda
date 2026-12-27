<?php

namespace App\Services\Documents;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\InAppNotification;
use App\Models\User;
use App\Services\Auth\AccountAccess;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use App\Services\Management\BusinessWrite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

final class DocumentWorkflow
{
    public static function draft(User $actor, int $id, bool $lock = false): Document
    {
        $query = DocumentAccess::visibleTo($actor);
        if ($lock) { $query->lockForUpdate(); }
        $doc = $query->findOrFail($id);
        Gate::forUser($actor)->authorize('view', $doc);
        abort_unless($doc->status === DocumentStatus::Draft, 409);
        return $doc;
    }

    public static function revision(User $actor, int $id, bool $lock = false): Document
    {
        $query = DocumentAccess::visibleTo($actor);
        if ($lock) { $query->lockForUpdate(); }
        $doc = $query->findOrFail($id);
        Gate::forUser($actor)->authorize('view', $doc);
        abort_unless($doc->status === DocumentStatus::RevisionRequired, 409);
        Gate::forUser($actor)->authorize('update', $doc);
        return $doc;
    }

    public static function submission(User $actor, Document $doc, bool $lock = false): ApprovalHistory
    {
        $query = RelatedAccess::histories($actor)->where('document_id', $doc->id)
            ->whereIn('action', [ApprovalAction::Submit->value, ApprovalAction::Resubmit->value])->orderByDesc('id');
        if ($lock) { $query->lockForUpdate(); }
        return $query->firstOrFail();
    }

    public static function revisionEpoch(User $actor, Document $doc, int $expected, bool $lock = false): ApprovalHistory
    {
        $history = self::submission($actor, $doc, $lock);
        abort_unless($history->id === $expected, 409, 'Siklus revisi telah berubah. Muat ulang halaman.');
        return $history;
    }

    private static function editable(User $actor, int $id, ?int $expectedHistory, bool $lock = false): Document
    {
        if ($expectedHistory === null) { return self::draft($actor, $id, $lock); }
        $doc = self::revision($actor, $id, $lock);
        self::revisionEpoch($actor, $doc, $expectedHistory, $lock);
        return $doc;
    }

    public function upload(User $actor, int $id, UploadedFile $file, ?int $expectedHistory = null): DocumentAttachment
    {
        Gate::forUser($actor)->authorize('upload', self::editable($actor, $id, $expectedHistory));
        $info = PrivateFile::inspect($file);
        $disk = Storage::disk('documents');
        $name = Str::uuid()->toString().'.'.$info['extension'];
        $path = $id.'/'.$name;
        try {
            // No DB lock is held during the initial storage write.
            if ($disk->putFileAs((string) $id, $file, $name, ['visibility' => 'private']) !== $path
                || ! $disk->exists($path) || $disk->size($path) !== $info['size']) {
                abort(503, 'Penyimpanan berkas gagal.');
            }
            return BusinessWrite::run(function () use ($actor, $id, $info, $path, $name, $expectedHistory): DocumentAttachment {
                $doc = self::editable($actor, $id, $expectedHistory, true);
                Gate::forUser($actor)->authorize('upload', $doc);
                $attachment = new DocumentAttachment;
                if (! $attachment->forceFill([
                    'document_id' => $doc->id, 'uploaded_by' => $actor->id,
                    'version' => (int) RelatedAccess::attachments($actor)->where('document_id', $doc->id)->max('version') + 1,
                    'original_name' => $info['original'], 'stored_name' => $name,
                    'file_path' => $path, 'mime_type' => $info['mime'], 'file_size' => $info['size'],
                ])->saveOrFail()) { throw new \RuntimeException('Attachment save cancelled.'); }
                BusinessWrite::log($actor, ActivityType::FileUploaded, 'Versi berkas #'.$attachment->version.' diunggah.', $doc->id);
                return $attachment;
            });
        } catch (Throwable $error) {
            // If committed or outcome unknown, retain file; never delete an existing version.
            try {
                if (! DocumentAttachment::query()->where('file_path', $path)->exists()) {
                    $disk->delete($path);
                }
            } catch (Throwable) {
                // Reconciliation required; avoid overriding original exception.
            }
            throw $error;
        }
    }

    public static function validPath(DocumentAttachment $file): bool
    {
        $ext = array_search($file->mime_type, PrivateFile::MIMES, true);
        return $ext !== false
            && preg_match('/^[0-9a-f-]{36}\.'.preg_quote($ext, '/').'$/D', $file->stored_name) === 1
            && $file->file_path === $file->document_id.'/'.$file->stored_name
            && $file->file_size > 0 && $file->file_size <= PrivateFile::MAX_BYTES;
    }

    public static function ensureStored(DocumentAttachment $file): void
    {
        if (! self::validPath($file)) {
            throw ValidationException::withMessages(['submission' => 'Unggah berkas utama yang valid.']);
        }
        $disk = Storage::disk('documents');
        if (! $disk->exists($file->file_path) || $disk->size($file->file_path) !== $file->file_size) {
            throw ValidationException::withMessages(['submission' => 'Berkas tidak tersedia atau tidak sesuai.']);
        }
    }

    public function submit(User $actor, int $id, int $expectedVersion): ApprovalHistory
    {
        return $this->send($actor, $id, $expectedVersion, null);
    }

    public function resubmit(User $actor, int $id, int $expectedVersion, int $expectedHistory): ApprovalHistory
    {
        return $this->send($actor, $id, $expectedVersion, $expectedHistory);
    }

    private function send(User $actor, int $id, int $expectedVersion, ?int $expectedHistory): ApprovalHistory
    {
        $resend = $expectedHistory !== null;
        $ability = $resend ? 'resubmit' : 'submit';
        Gate::forUser($actor)->authorize($ability, self::editable($actor, $id, $expectedHistory));
        return BusinessWrite::run(function () use ($actor, $id, $expectedVersion, $expectedHistory, $resend, $ability): ApprovalHistory {
            $doc = self::editable($actor, $id, $expectedHistory, true);
            Gate::forUser($actor)->authorize($ability, $doc);
            $category = $doc->category()->first();
            if (! $category || ! Gate::forUser($actor)->allows('selectForSubmission', $category)
                || ! is_string($doc->title) || trim($doc->title) === '' || ! $doc->document_date) {
                throw ValidationException::withMessages(['submission' => 'Judul, tanggal, dan kategori aktif wajib diisi.']);
            }
            $file = RelatedAccess::attachments($actor)->where('document_id', $doc->id)->orderByDesc('version')->first();
            if (! $file) { throw ValidationException::withMessages(['submission' => 'Unggah berkas utama yang valid.']); }
            abort_unless($file->version === $expectedVersion, 409);
            self::ensureStored($file);
            if ($resend) {
                $previous = self::revisionEpoch($actor, $doc, $expectedHistory, true);
                $oldFile = RelatedAccess::attachments($actor)->where('document_id', $doc->id)->findOrFail($previous->attachment_id);
                if ($file->version <= $oldFile->version) {
                    throw ValidationException::withMessages(['submission' => 'Unggah versi berkas revisi baru sebelum kirim ulang.']);
                }
            }
            $heads = User::query()->activeBranchHeads()->get();
            abort_unless($heads->count() === 1 && AccountAccess::permits($heads->first()), 409, 'Kepala Cabang aktif belum valid.');
            $recipients = User::query()->where('is_active', true)
                ->whereIn('role', [UserRole::Administrator->value, UserRole::KepalaCabang->value])->get()
                ->filter(fn (User $recipient) => AccountAccess::permits($recipient))->unique('id');
            $now = now();
            $from = $doc->status;
            $to = $resend ? DocumentStatus::Resubmitted : DocumentStatus::PendingApproval;
            abort_unless($from->allowsTransitionTo($to), 409);
            $doc->forceFill(['status' => $to, 'last_submitted_at' => $now]);
            if (! $resend) { $doc->submitted_at = $now; }
            if (! $doc->saveOrFail()) { throw new \RuntimeException('Submission status save cancelled.'); }
            $snapshot = [
                'title' => $doc->title, 'document_number' => $doc->document_number, 'category_id' => $category->id,
                'category_name' => $category->name, 'document_date' => $doc->document_date->format('Y-m-d'), 'description' => $doc->description,
            ];
            $history = self::history($actor, $doc, $file, $resend ? ApprovalAction::Resubmit : ApprovalAction::Submit, $from, $to, $snapshot);
            if ($resend) {
                abort_unless($doc->status->allowsTransitionTo(DocumentStatus::PendingApproval), 409);
                self::history($actor, $doc, $file, ApprovalAction::Requeue, $to, DocumentStatus::PendingApproval, $snapshot);
                if (! $doc->forceFill(['status' => DocumentStatus::PendingApproval])->saveOrFail()) { throw new \RuntimeException('Requeue save cancelled.'); }
            }
            foreach ($recipients as $recipient) {
                $notification = new InAppNotification;
                if (! $notification->forceFill(['user_id' => $recipient->id, 'approval_history_id' => $history->id,
                    'title' => $resend ? 'Pengiriman ulang dokumen' : 'Pengajuan dokumen baru',
                    'message' => 'Dokumen #'.$doc->id.' menunggu persetujuan.'])->saveOrFail()) { throw new \RuntimeException('Notification save cancelled.'); }
            }
            BusinessWrite::log($actor, $resend ? ActivityType::DocumentResubmitted : ActivityType::DocumentSubmitted,
                $resend ? 'Dokumen dikirim ulang dan kembali ke antrean.' : 'Dokumen dikirim.', $doc->id);
            return $history;
        });
    }

    private static function history(User $actor, Document $doc, DocumentAttachment $file, ApprovalAction $action,
        DocumentStatus $from, DocumentStatus $to, array $snapshot): ApprovalHistory
    {
        $history = new ApprovalHistory;
        if (! $history->forceFill([
            'document_id' => $doc->id, 'user_id' => $actor->id, 'attachment_id' => $file->id,
            'action' => $action, 'previous_status' => $from, 'new_status' => $to,
            'actor_name_snapshot' => $actor->name, 'actor_role_snapshot' => UserRole::Pengirim,
            'metadata_snapshot' => $snapshot,
        ])->saveOrFail()) { throw new \RuntimeException('Submission history save cancelled.'); }
        return $history;
    }
}
