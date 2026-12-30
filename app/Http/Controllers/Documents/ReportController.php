<?php

namespace App\Http\Controllers\Documents;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\Authorization\DocumentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Document::class);
        $data = $this->filters($request);
        $query = $this->query($request, $data);
        $rows = (clone $query)->with(['owner:id,name', 'category:id,name'])
            ->latest('last_submitted_at')->latest('id')->paginate(20)->withQueryString();
        $summary = (clone $query)->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');
        $categories = \App\Models\DocumentCategory::query()->orderBy('name')->get(['id', 'name']);

        return view('documents.reports', compact('rows', 'summary', 'categories'));
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Document::class);
        $data = $this->filters($request);
        $query = $this->query($request, $data)->with(['owner:id,name', 'category:id,name']);
        $filename = 'sipanda-laporan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Nomor Dokumen', 'Judul', 'Kategori', 'Pengirim', 'Status', 'Tanggal Pengajuan']);
            foreach ($query->cursor() as $document) {
                $values = [
                    $document->document_number,
                    $document->title,
                    $document->category?->name,
                    $document->owner?->name,
                    $document->status->label(),
                    $document->last_submitted_at?->format('Y-m-d H:i:s'),
                ];
                fputcsv($out, array_map(static fn ($value): string => self::csvSafe((string) $value), $values));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::enum(DocumentStatus::class)],
            'category_id' => ['nullable', 'integer', 'exists:document_categories,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
    }

    private function query(Request $request, array $data)
    {
        $query = DocumentAccess::visibleTo($request->user())
            ->where('status', '!=', DocumentStatus::Draft->value)
            ->whereNotNull('submitted_at');
        if (filled($data['status'] ?? null)) {
            $query->where('status', $data['status']);
        }
        if (filled($data['category_id'] ?? null)) {
            $query->where('category_id', $data['category_id']);
        }
        if (filled($data['from'] ?? null)) {
            $query->whereDate('last_submitted_at', '>=', $data['from']);
        }
        if (filled($data['to'] ?? null)) {
            $query->whereDate('last_submitted_at', '<=', $data['to']);
        }
        return $query;
    }

    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
