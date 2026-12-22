<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        FixtureGuard::environment();
        return [
            'user_id' => User::factory()->pengirim(),
            'category_id' => null,
            'title' => null,
            'document_number' => null,
            'document_date' => null,
            'description' => null,
            'status' => DocumentStatus::Draft,
            'submitted_at' => null,
            'last_submitted_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this;
    }

    public function complete(): static
    {
        return $this->state(fn () => [
            'category_id' => DocumentCategory::factory(),
            'title' => 'Simulasi '.fake()->sentence(3),
            'document_date' => now()->toDateString(),
            'description' => 'Data sintetis DB-03',
        ]);
    }

    /**
     * Non-draft states require an explicit shared active head.
     * Scenario history is built after create, inside a transaction.
     * Resubmitted is a scenario, never a persistent final status.
     */
    public function scenario(DocumentStatus $status, User $head): static
    {
        if ($status === DocumentStatus::Draft) {
            return $this->draft();
        }
        return $this->complete()->afterCreating(
            fn (Document $document) => DocumentScenario::populate($document, $head, $status)
        );
    }

    public function pendingApproval(User $head): static { return $this->scenario(DocumentStatus::PendingApproval, $head); }
    public function approved(User $head): static { return $this->scenario(DocumentStatus::Approved, $head); }
    public function rejected(User $head): static { return $this->scenario(DocumentStatus::Rejected, $head); }
    public function revisionRequired(User $head): static { return $this->scenario(DocumentStatus::RevisionRequired, $head); }
    public function resubmitted(User $head): static { return $this->scenario(DocumentStatus::Resubmitted, $head); }
}
