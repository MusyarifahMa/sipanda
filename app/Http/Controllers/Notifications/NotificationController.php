<?php

namespace App\Http\Controllers\Notifications;

use App\Models\InAppNotification;
use App\Services\Authorization\RelatedAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class NotificationController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', InAppNotification::class);
        $notifications = RelatedAccess::notifications($request->user())
            ->latest('created_at')->latest('id')->paginate(15)->withQueryString();

        return view('notifications.index', compact('notifications'));
    }

    public function show(Request $request, int $id): View
    {
        $notification = RelatedAccess::notifications($request->user())->findOrFail($id);
        Gate::authorize('view', $notification);
        if ($notification->read_at === null) {
            Gate::authorize('markRead', $notification);
            $notification->forceFill(['read_at' => now()])->saveOrFail();
        }
        $history = $notification->approvalHistory()->with(['document.category'])->firstOrFail();

        return view('notifications.show', compact('notification', 'history'));
    }

    public function markRead(Request $request, int $id): RedirectResponse
    {
        $notification = RelatedAccess::notifications($request->user())->findOrFail($id);
        Gate::authorize('markRead', $notification);
        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->saveOrFail();
        }
        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAll(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', InAppNotification::class);
        RelatedAccess::notifications($request->user())->whereNull('read_at')
            ->update(['read_at' => now()]);
        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
