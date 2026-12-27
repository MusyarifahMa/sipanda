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

    public function upload(User $actor, int $id, UploadedFile $file): DocumentAttachment
    {
        Gate::forUser($actor)->authorize('upload', self::draft($actor, $id));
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
            return BusinessWrite::run(function () use ($actor, $id, $info, $path, $name): DocumentAttachment {
                $doc = self::draft($actor, $id, true);
                Gate::forUser($actor)->authorize('upload', $doc);
                $attachment = new DocumentAttachment;
                $attachment->forceFill([
                    'document_id' => $doc->id, 'uploaded_by' => $actor->id,
                    'version' => (int) $doc->attachments()->max('version') + 1,
                    'original_name' => $info['original'], 'stored_name' => $name,
                    'file_path' => $path, 'mime_type' => $info['mime'], 'file_size' => $info['size'],
                ])->saveOrFail();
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

    public function submit(User $actor, int $id, int $expectedVersion): ApprovalHistory
    {
        Gate::forUser($actor)->authorize('submit', self::draft($actor, $id));
        return BusinessWrite::run(function () use ($actor, $id, $expectedVersion): ApprovalHistory {
            $doc = self::draft($actor, $id, true);
            Gate::forUser($actor)->authorize('submit', $doc);
            $category = $doc->category()->first();
            if (! $category || ! Gate::forUser($actor)->allows('selectForSubmission', $category)
                || ! is_string($doc->title) || trim($doc->title) === '' || ! $doc->document_date) {
                throw ValidationException::withMessages(['submission' => 'Judul, tanggal, dan kategori aktif wajib diisi.']);
            }
            $file = $doc->latestUploadedAttachment()->first();
            if (! $file || ! self::validPath($file)) {
                throw ValidationException::withMessages(['submission' => 'Unggah berkas utama yang valid.']);
            }
            abort_unless($file->version === $expectedVersion, 409);
            $disk = Storage::disk('documents');
            if (! $disk->exists($file->file_path) || $disk->size($file->file_path) !== $file->file_size) {
                throw ValidationException::withMessages(['submission' => 'Berkas tidak tersedia atau tidak sesuai.']);
            }
            $heads = User::query()->activeBranchHeads()->get();
            abort_unless($heads->count() === 1 && AccountAccess::permits($heads->first()), 409, 'Kepala Cabang aktif belum valid.');
            $recipients = User::query()->where('is_active', true)
                ->whereIn('role', [UserRole::Administrator->value, UserRole::KepalaCabang->value])->get()
                ->filter(fn (User $recipient) => AccountAccess::permits($recipient))->unique('id');
            $now = now();
            $doc->forceFill(['status' => DocumentStatus::PendingApproval, 'submitted_at' => $now, 'last_submitted_at' => $now])->saveOrFail();
            $history = new ApprovalHistory;
            $history->forceFill([
                'document_id' => $doc->id, 'user_id' => $actor->id, 'attachment_id' => $file->id,
                'action' => ApprovalAction::Submit, 'previous_status' => DocumentStatus::Draft,
                'new_status' => DocumentStatus::PendingApproval,
                'actor_name_snapshot' => $actor->name, 'actor_role_snapshot' => UserRole::Pengirim,
                'metadata_snapshot' => [
                    'title' => $doc->title, 'document_number' => $doc->document_number, 'category_id' => $category->id,
                    'category_name' => $category->name, 'document_date' => $doc->document_date->format('Y-m-d'), 'description' => $doc->description,
                ],
            ])->saveOrFail();
            foreach ($recipients as $recipient) {
                $notification = new InAppNotification;
                $notification->forceFill(['user_id' => $recipient->id, 'approval_history_id' => $history->id,
                    'title' => 'Pengajuan dokumen baru', 'message' => 'Dokumen #'.$doc->id.' menunggu persetujuan.'])->saveOrFail();
            }
            BusinessWrite::log($actor, ActivityType::DocumentSubmitted, 'Dokumen dikirim.', $doc->id);
            return $history;
        });
    }
}
