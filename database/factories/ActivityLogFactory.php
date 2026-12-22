<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityLog> */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        FixtureGuard::environment();
        return [
            'user_id' => null, 'activity' => ActivityType::LoginFailed,
            'description' => 'Simulasi DB-03: unknown actor', 'actor_name_snapshot' => null,
            'actor_role_snapshot' => null, 'document_id' => null, 'created_at' => now(),
        ];
    }

    public function forActor(User $actor, ActivityType $type, ?Document $document = null): static
    {
        return $this->state(fn () => [
            'user_id' => $actor->id, 'activity' => $type,
            'description' => 'Simulasi DB-03: '.$type->label(),
            'actor_name_snapshot' => $actor->name, 'actor_role_snapshot' => $actor->role,
            'document_id' => $document?->id,
        ]);
    }
}
