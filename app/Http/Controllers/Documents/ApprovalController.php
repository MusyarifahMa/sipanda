<?php

namespace App\Http\Controllers\Documents;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use App\Services\Documents\ApprovalCommand;
use App\Services\Documents\DocumentWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ApprovalController
{
    public function index(Request $request, ?int $id = null)
    {
        $actor = $request->user();
        Gate::authorize('viewAny', Document::class);
        $queue = DocumentAccess::visibleTo($actor)->where('status', DocumentStatus::PendingApproval->value)
            ->whereHas('latestSubmittedHistory');
        $documents = (clone $queue)->with('latestSubmittedHistory')->latest('last_submitted_at')
            ->orderByDesc('id')->paginate(15)->withPath(route('approvals.index'));
        $document = $id !== null ? (clone $queue)->findOrFail($id) : $documents->first();
        $history = $attachment = $histories = null;
        if ($document) {
            Gate::authorize('view', $document);
            $history = DocumentWorkflow::submission($actor, $document);
            $attachment = RelatedAccess::attachments($actor)->where('document_id', $document->id)->findOrFail($history->attachment_id);
            $histories = RelatedAccess::histories($actor)->where('document_id', $document->id)->orderByDesc('id')->paginate(20, ['*'], 'history_page');
        }
        return view('documents.approvals', compact('documents', 'document', 'history', 'attachment', 'histories'));
    }

    public function decide(Request $request, int $id, string $action, ApprovalCommand $command)
    {
        $event = ApprovalAction::tryFrom($action);
        abort_unless(in_array($event, [ApprovalAction::Review, ApprovalAction::Approve, ApprovalAction::Reject, ApprovalAction::RequestRevision], true), 404);
        $data = $request->validate([
            'expected_history_id' => ['required', 'integer', 'min:1'],
            'notes' => [in_array($event, [ApprovalAction::Reject, ApprovalAction::RequestRevision], true) ? 'required' : 'nullable', 'string', 'max:10000'],
        ]);
        $command->execute($request->user(), $id, $event, (int) $data['expected_history_id'], $data['notes'] ?? null);
        return redirect()->route('documents.show', $id)->with('status', $event->label().' berhasil dicatat.');
    }
}
