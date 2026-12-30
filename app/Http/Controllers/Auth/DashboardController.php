<?php

namespace App\Http\Controllers\Auth;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RoleAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DashboardController
{
    public function show(Request $request): View
    {
        $actor = $request->user();
        $role = RoleAccess::role($actor);
        abort_unless($role !== null, 403);

        $visible = DocumentAccess::visibleTo($actor);
        $counts = (clone $visible)->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')->pluck('aggregate', 'status');
        $recent = (clone $visible)->with(['owner:id,name', 'category:id,name'])
            ->latest('last_submitted_at')->latest('id')->limit(8)->get();

        $reviewQueue = in_array($role, [UserRole::Administrator, UserRole::KepalaCabang], true)
            ? (clone $visible)->where('status', DocumentStatus::PendingApproval->value)->count()
            : 0;
        $draftCount = $role === UserRole::Pengirim
            ? (clone $visible)->where('status', DocumentStatus::Draft->value)->count()
            : 0;
        $activity = $role === UserRole::Administrator
            ? ActivityLog::query()->latest('created_at')->latest('id')->limit(8)->get()
            : collect();

        return view('auth.dashboard', compact(
            'counts', 'recent', 'reviewQueue', 'draftCount', 'activity',
        ));
    }
}
