<?php

namespace App\Http\Controllers\Management;

use App\Models\ActivityLog;
use App\Services\Authorization\RelatedAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ActivityLogController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ActivityLog::class);
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'activity' => ['nullable', 'string', 'max:48', Rule::exists('activity_logs', 'activity')],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = RelatedAccess::logs($request->user())->with(['actor:id,name', 'document:id,title']);
        if (filled($data['q'] ?? null)) {
            $query->where(function ($scope) use ($data): void {
                $scope->where('description', 'like', '%'.$data['q'].'%')
                    ->orWhere('actor_name_snapshot', 'like', '%'.$data['q'].'%');
            });
        }
        foreach (['activity'] as $field) {
            if (filled($data[$field] ?? null)) {
                $query->where($field, $data[$field]);
            }
        }
        if (filled($data['from'] ?? null)) {
            $query->whereDate('created_at', '>=', $data['from']);
        }
        if (filled($data['to'] ?? null)) {
            $query->whereDate('created_at', '<=', $data['to']);
        }
        $logs = $query->latest('created_at')->latest('id')->paginate(20)->withQueryString();
        $activities = ActivityLog::query()->distinct()->orderBy('activity')->pluck('activity');

        return view('management.activity-logs', compact('logs', 'activities'));
    }
}
