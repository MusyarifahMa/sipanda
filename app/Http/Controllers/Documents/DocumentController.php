<?php

namespace App\Http\Controllers\Documents;

use App\Models\Document;
use App\Enums\DocumentStatus;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use App\Services\Documents\DocumentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

final class DocumentController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Document::class);
        $documents = DocumentAccess::visibleTo($request->user())->where('status', '!=', DocumentStatus::Draft->value)->whereHas('latestSubmittedHistory')
            ->whereNotNull('submitted_at')->with('latestSubmittedHistory')->latest('last_submitted_at')->orderByDesc('id')->paginate(15);
        return view('documents.index', compact('documents'));
    }

    public function show(Request $request, int $id)
    {
        $actor = $request->user();
        $document = DocumentAccess::visibleTo($actor)->where('status', '!=', DocumentStatus::Draft->value)->whereHas('latestSubmittedHistory')->findOrFail($id);
        Gate::authorize('view', $document);
        $history = RelatedAccess::histories($actor)->whereKey($document->latestSubmittedHistory()->firstOrFail()->id)->firstOrFail();
        $attachment = RelatedAccess::attachments($actor)->where('document_id', $id)->findOrFail($history->attachment_id);
        $histories = RelatedAccess::histories($actor)->where('document_id', $id)->orderByDesc('id')->paginate(20);
        $versions = RelatedAccess::attachments($actor)->where('document_id', $id)
            ->whereIn('id', RelatedAccess::histories($actor)->where('document_id', $id)
                ->whereIn('action', ['submit','resubmit'])->select('attachment_id'))
            ->orderByDesc('version')->get();
        $artifact = $document->status === DocumentStatus::Approved
            ? RelatedAccess::artifacts($actor)->whereHas('history', fn ($query) => $query->where('document_id', $id)->where('attachment_id', $attachment->id))->first()
            : null;
        return view('documents.show', compact('document', 'history', 'attachment', 'histories', 'versions', 'artifact'));
    }

    public function upload(Request $request, int $id, DocumentWorkflow $workflow)
    {
        Gate::authorize('upload', DocumentWorkflow::draft($request->user(), $id));
        $request->validate(['file' => ['required', 'file']]);
        $workflow->upload($request->user(), $id, $request->file('file'));
        return redirect()->route('management.drafts.edit', $id)->with('status', 'Versi berkas berhasil diunggah.');
    }

    public function submit(Request $request, int $id, DocumentWorkflow $workflow)
    {
        Gate::authorize('submit', DocumentWorkflow::draft($request->user(), $id));
        $data = $request->validate(['expected_version' => ['required', 'integer', 'min:1']]);
        $workflow->submit($request->user(), $id, (int) $data['expected_version']);
        return redirect()->route('documents.show', $id)->with('status', 'Dokumen dikirim untuk persetujuan.');
    }

    public function preview(Request $request, int $id)
    {
        return $this->serve($request, $id, false);
    }

    public function download(Request $request, int $id)
    {
        return $this->serve($request, $id, true);
    }

    private function serve(Request $request, int $id, bool $download)
    {
        $attachment = RelatedAccess::attachments($request->user())->findOrFail($id);
        Gate::authorize($download ? 'download' : 'preview', $attachment);
        abort_unless($download || $attachment->mime_type === 'application/pdf', 415);
        abort_unless(DocumentWorkflow::validPath($attachment), 404);
        $disk = Storage::disk('documents');
        abort_unless($disk->exists($attachment->file_path) && $disk->size($attachment->file_path) === $attachment->file_size, 404);
        return $disk->response($attachment->file_path, $attachment->stored_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], $download ? 'attachment' : 'inline');
    }
}
