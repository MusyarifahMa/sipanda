<?php

namespace Database\Factories;

use App\Enums\ApprovalAction;
use App\Models\ApprovalHistory;
use App\Models\InAppNotification;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InAppNotification> */
class InAppNotificationFactory extends Factory
{
    public function definition(): array
    {
        FixtureGuard::environment();
        return ['title' => 'Simulasi SIPANDA', 'message' => 'Notifikasi sintetis', 'read_at' => null, 'created_at' => now()];
    }

    public function forEvent(ApprovalHistory $event): static
    {
        $recipient = match ($event->action) {
            ApprovalAction::Submit, ApprovalAction::Resubmit => User::resolveActiveBranchHead(),
            ApprovalAction::Approve, ApprovalAction::Reject, ApprovalAction::RequestRevision => $event->document->owner,
            default => throw new \LogicException('No notification for this event.'),
        };
        return $this->state(fn () => [
            'user_id' => $recipient->id, 'approval_history_id' => $event->id,
            'title' => $event->action->label(), 'message' => 'Simulasi: '.$event->action->label(),
        ]);
    }

    public function read(): static
    {
        return $this->state(fn () => ['read_at' => now()]);
    }
}
