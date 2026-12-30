<?php

namespace App\Http\Controllers\Documents;

use App\Models\ApprovalArtifact;
use App\Services\ApprovalArtifacts\ArtifactFiles;
use App\Services\Authorization\RelatedAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

final class ApprovalArtifactController
{
    private function ready(Request $request, string $reference): ApprovalArtifact
    {
        $artifact = RelatedAccess::artifacts($request->user())->where('verification_id', $reference)
            ->where('state', ApprovalArtifact::READY)->firstOrFail();
        Gate::authorize('view', $artifact);
        return $artifact;
    }

    public function verify(Request $request, string $reference)
    {
        $artifact = $this->ready($request, $reference);
        try { fclose(ArtifactFiles::verifiedStream($artifact)); }
        catch (Throwable) { abort(404, 'PDF final tidak tersedia atau integritasnya tidak sesuai.'); }
        $history = RelatedAccess::histories($request->user())->findOrFail($artifact->approval_history_id);
        $attachment = RelatedAccess::attachments($request->user())->findOrFail($history->attachment_id);
        return response()->view('documents.verify-approval', compact('artifact', 'history', 'attachment'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function preview(Request $request, string $reference)
    {
        return $this->serve($request, $reference, false);
    }

    public function download(Request $request, string $reference)
    {
        return $this->serve($request, $reference, true);
    }

    private function serve(Request $request, string $reference, bool $download)
    {
        $artifact = $this->ready($request, $reference);
        Gate::authorize($download ? 'download' : 'view', $artifact);
        try { $stream = ArtifactFiles::verifiedStream($artifact); }
        catch (Throwable) { abort(404, 'PDF final tidak tersedia atau integritasnya tidak sesuai.'); }
        $name = 'SIPANDA-final-'.$artifact->id.'.pdf';
        return response()->stream(static function () use ($stream): void {
            try { fpassthru($stream); } finally { fclose($stream); }
        }, 200, [
            'Content-Type' => 'application/pdf', 'Content-Length' => (string) $artifact->final_size,
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
