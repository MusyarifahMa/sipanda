<?php

namespace App\Http\Controllers\Management;

use App\Enums\ActivityType;
use App\Models\DocumentCategory;
use App\Services\Management\BusinessWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class CategoryController
{
    public function index()
    {
        Gate::authorize('viewAny', DocumentCategory::class);
        return view('management.categories', ['categories' => DocumentCategory::query()->orderBy('name')->orderBy('id')->paginate(15)]);
    }

    public function create()
    {
        Gate::authorize('create', DocumentCategory::class);
        return view('management.category-form', ['category' => null]);
    }

    public function edit(int $id)
    {
        $category = DocumentCategory::query()->findOrFail($id);
        Gate::authorize('update', $category);
        return view('management.category-form', compact('category'));
    }

    private function fields(Request $request): array
    {
        return $request->validate(['name' => ['required','string','max:255'], 'description' => ['nullable','string','max:5000']]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', DocumentCategory::class);
        $data = $this->fields($request);
        BusinessWrite::run(function () use ($request, $data): void {
            Gate::authorize('create', DocumentCategory::class);
            $category = DocumentCategory::create($data);
            BusinessWrite::log($request->user(), ActivityType::CategoryCreated, 'Kategori #'.$category->id.' dibuat.');
        });
        return redirect()->route('management.categories.index')->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('update', DocumentCategory::query()->findOrFail($id));
        $data = $this->fields($request);
        BusinessWrite::run(function () use ($request, $id, $data): void {
            $category = DocumentCategory::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $category);
            $category->update($data);
            BusinessWrite::log($request->user(), ActivityType::CategoryUpdated, 'Kategori #'.$id.' diperbarui.');
        });
        return redirect()->route('management.categories.index')->with('status', 'Kategori diperbarui.');
    }

    public function deactivate(Request $request, int $id)
    {
        BusinessWrite::run(function () use ($request, $id): void {
            $category = DocumentCategory::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('deactivate', $category);
            if (! $category->is_active) { return; }
            $category->forceFill(['is_active' => false])->save();
            BusinessWrite::log($request->user(), ActivityType::CategoryDeactivated, 'Kategori #'.$id.' dinonaktifkan.');
        });
        return redirect()->route('management.categories.index')->with('status', 'Kategori dinonaktifkan.');
    }
}
