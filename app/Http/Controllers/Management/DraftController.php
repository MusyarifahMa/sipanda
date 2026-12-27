<?php

namespace App\Http\Controllers\Management;

use App\Enums\ActivityType;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use App\Services\Management\BusinessWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class DraftController
{
    private function drafts(Request $request)
    {
        return DocumentAccess::visibleTo($request->user())->where('status', DocumentStatus::Draft->value);
    }

    public function index(Request $request)
    {
        Gate::authorize('create', Document::class);
        return view('management.drafts', ['drafts' => $this->drafts($request)->with('category')->latest('updated_at')->orderByDesc('id')->paginate(15)]);
    }

    private function categories(): array
    {
        return DocumentCategory::query()->active()->orderBy('name')->get()->mapWithKeys(fn ($category) => [$category->id => $category->name.' (#'.$category->id.')'])->all();
    }

    public function create()
    {
        Gate::authorize('create', Document::class);
        return view('management.draft-form', ['draft' => null, 'categories' => $this->categories()]);
    }

    public function edit(Request $request, int $id)
    {
        $draft = $this->drafts($request)->findOrFail($id);
        Gate::authorize('update', $draft);
        return view('management.draft-form', ['draft' => $draft, 'categories' => $this->categories(),
            'attachments' => RelatedAccess::attachments($request->user())->where('document_id', $id)->orderByDesc('version')->get()]);
    }

    private function fields(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable','string','max:255'],
            'document_number' => ['nullable','string','max:100'],
            'category_id' => ['nullable','integer','min:1'],
            'document_date' => ['nullable','date_format:Y-m-d'],
            'description' => ['nullable','string','max:10000'],
        ]);
    }

    private function validateCategory(array $data): void
    {
        if (! empty($data['category_id'])) {
            $category = DocumentCategory::query()->find($data['category_id']);
            if (! $category || ! Gate::allows('selectForSubmission', $category)) {
                throw ValidationException::withMessages(['category_id' => 'Pilih kategori aktif.']);
            }
        }
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Document::class);
        $data = $this->fields($request);
        $id = BusinessWrite::run(function () use ($request, $data): int {
            Gate::authorize('create', Document::class);
            $this->validateCategory($data);
            $draft = new Document($data);
            $draft->forceFill(['user_id' => $request->user()->id, 'status' => DocumentStatus::Draft])->save();
            BusinessWrite::log($request->user(), ActivityType::DocumentCreated, 'Draft dibuat.', $draft->id);
            return $draft->id;
        });
        return redirect()->route('management.drafts.edit', $id)->with('status', 'Draft tersimpan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('update', $this->drafts($request)->findOrFail($id));
        $data = $this->fields($request);
        BusinessWrite::run(function () use ($request, $id, $data): void {
            $draft = $this->drafts($request)->lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $draft);
            $this->validateCategory($data);
            $draft->update($data);
        });
        return redirect()->route('management.drafts.edit', $id)->with('status', 'Draft diperbarui.');
    }
}
