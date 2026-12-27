<?php

namespace App\Http\Controllers\Documents;

use App\Enums\ApprovalAction;
use App\Models\DocumentCategory;
use App\Services\Authorization\RelatedAccess;
use App\Services\Documents\DocumentWorkflow;
use App\Services\Management\BusinessWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class RevisionController
{
    public function edit(Request $request, int $id)
    {
        $actor = $request->user();
        $document = DocumentWorkflow::revision($actor, $id);
        $history = DocumentWorkflow::submission($actor, $document);
        $decision = RelatedAccess::histories($actor)->where('document_id', $id)->where('id', '>', $history->id)
            ->where('action', ApprovalAction::RequestRevision->value)->latest('id')->firstOrFail();
        $attachments = RelatedAccess::attachments($actor)->where('document_id', $id)->orderByDesc('version')->get();
        $submittedAttachment = RelatedAccess::attachments($actor)->where('document_id', $id)->findOrFail($history->attachment_id);
        $categories = DocumentCategory::query()->active()->orderBy('name')->get()
            ->mapWithKeys(fn ($category) => [$category->id => $category->name.' (#'.$category->id.')'])->all();
        return view('documents.revision', compact('document', 'history', 'decision', 'attachments', 'categories', 'submittedAttachment'));
    }

    public function update(Request $request, int $id)
    {
        $actor = $request->user();
        DocumentWorkflow::revision($actor, $id);
        $data = $request->validate([
            'expected_history_id' => ['required', 'integer', 'min:1'],
            'title' => ['nullable','string','max:255'],
            'document_number' => ['nullable','string','max:100'],
            'category_id' => ['nullable','integer','min:1'],
            'document_date' => ['nullable','date_format:Y-m-d'],
            'description' => ['nullable','string','max:10000'],
        ]);
        $epoch = (int) $data['expected_history_id'];
        unset($data['expected_history_id']);
        BusinessWrite::run(function () use ($actor, $id, $epoch, $data): void {
            $document = DocumentWorkflow::revision($actor, $id, true);
            DocumentWorkflow::revisionEpoch($actor, $document, $epoch, true);
            if (! empty($data['category_id'])) {
                $category = DocumentCategory::query()->find($data['category_id']);
                if (! $category || ! Gate::forUser($actor)->allows('selectForSubmission', $category)) {
                    throw ValidationException::withMessages(['category_id' => 'Pilih kategori aktif.']);
                }
            }
            if (! $document->fill($data)->saveOrFail()) { throw new \RuntimeException('Revision save cancelled.'); }
        });
        return redirect()->route('revisions.edit', $id)->with('status', 'Perubahan revisi tersimpan.');
    }

    public function upload(Request $request, int $id, DocumentWorkflow $workflow)
    {
        DocumentWorkflow::revision($request->user(), $id);
        $data = $request->validate(['expected_history_id' => ['required','integer','min:1'], 'file' => ['required','file']]);
        $workflow->upload($request->user(), $id, $request->file('file'), (int) $data['expected_history_id']);
        return redirect()->route('revisions.edit', $id)->with('status', 'Versi revisi berhasil diunggah.');
    }

    public function resubmit(Request $request, int $id, DocumentWorkflow $workflow)
    {
        DocumentWorkflow::revision($request->user(), $id);
        $data = $request->validate(['expected_history_id' => ['required','integer','min:1'], 'expected_version' => ['required','integer','min:1']]);
        $workflow->resubmit($request->user(), $id, (int) $data['expected_version'], (int) $data['expected_history_id']);
        return redirect()->route('documents.show', $id)->with('status', 'Dokumen berhasil dikirim ulang dan kembali menunggu persetujuan.');
    }
}
