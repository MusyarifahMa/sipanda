<?php

namespace App\Services\Management;

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\AccountAccess;
use Closure;
use Illuminate\Support\Facades\DB;

/** Serialize account/category/draft mutations; share the provisioning mutex. */
final class BusinessWrite
{
    public static function run(Closure $work): mixed
    {
        $db = DB::connection();
        if (app()->environment('testing') && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:') {
            return $db->transaction($work);
        }
        abort_unless($db->getDriverName() === 'mysql', 503);
        // Same key as existing initial provisioner. Acquire before transaction.
        $key = 'sipanda-db03:'.$db->getDatabaseName();
        abort_unless((int) $db->selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$key])->acquired === 1, 503);
        try {
            return $db->transaction($work);
        } finally {
            $db->selectOne('SELECT RELEASE_LOCK(?) AS released', [$key]);
        }
    }

    public static function log(User $actor, ActivityType $type, string $description, ?int $documentId = null): void
    {
        $log = new ActivityLog;
        if (! $log->forceFill([
            'user_id' => $actor->id,
            'actor_name_snapshot' => $actor->name,
            'actor_role_snapshot' => AccountAccess::role($actor),
            'activity' => $type,
            'description' => $description,
            'document_id' => $documentId,
        ])->saveOrFail()) { throw new \RuntimeException('Activity log save cancelled.'); }
    }
}
