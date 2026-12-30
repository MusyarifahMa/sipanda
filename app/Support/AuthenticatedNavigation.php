<?php

namespace App\Support;

use App\Models\User;
use App\Enums\UserRole;
use App\Services\Authorization\RoleAccess;
use App\Models\InAppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Presentation only: never grants access to an endpoint. */
final class AuthenticatedNavigation
{
    public static function make(User $actor, Request $request): array
    {
        $role = RoleAccess::role($actor);
        abort_unless($role !== null, 403);

        // Only implemented and registered routes are exposed. Future business
        // entries require both a registered route and its own authorization contract.
        $route = 'dashboard.'.$role->value;
        $items = [];
        if (Route::has($route)) {
            $items[] = [
                'label' => 'Dashboard',
                'icon' => 'layout-dashboard',
                'href' => route($route),
                'active' => $request->routeIs($route),
            ];
        }

        $modules = match ($role) {
            UserRole::Administrator => [
                ['management.users.index', 'management.users.*', 'Manajemen Pengguna', 'users'],
                ['management.categories.index', 'management.categories.*', 'Manajemen Kategori', 'folder-open'],
                ['documents.index', 'documents.*', 'Dokumen Masuk', 'file-text'],
                ['approvals.index', 'approvals.*', 'Persetujuan Dokumen', 'file-text'],
                ['documents.reports', 'documents.reports*', 'Laporan Dokumen', 'chart-no-axes-column'],
                ['activity-logs.index', 'activity-logs.*', 'Log Aktivitas', 'history'],
            ],
            UserRole::Pengirim => [
                ['management.drafts.index', 'management.drafts.*', 'Draft Saya', 'file-text'],
                ['documents.index', 'documents.*', 'Dokumen Saya', 'folder-open'],
            ],
            UserRole::KepalaCabang => [
                ['documents.index', 'documents.*', 'Dokumen Masuk', 'file-text'],
                ['approvals.index', 'approvals.*', 'Persetujuan Dokumen', 'file-text'],
                ['documents.reports', 'documents.reports*', 'Laporan Dokumen', 'chart-no-axes-column'],
            ],
        };
        foreach ($modules as [$name, $pattern, $label, $icon]) {
            if (Route::has($name)) {
                $items[] = ['label' => $label, 'icon' => $icon, 'href' => route($name), 'active' => $request->routeIs($pattern)];
            }
        }

        $notificationCount = InAppNotification::query()->where('user_id', $actor->id)->whereNull('read_at')->count();
        $notification = null;
        if (Route::has('notifications.index')) {
            $notification = [
                'label' => 'Notifikasi',
                'icon' => 'bell',
                'href' => route('notifications.index'),
                'active' => $request->routeIs('notifications.*'),
                'count' => $notificationCount,
            ];
        }

        return [
            'name' => $actor->name,
            'roleLabel' => $role->label(),
            'items' => $items,
            'notification' => $notification,
            'notificationCount' => $notificationCount,
            'notificationUrl' => $notification['href'] ?? null,
            'logoutUrl' => Route::has('logout') ? route('logout') : null,
        ];
    }
}
