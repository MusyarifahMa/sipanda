<?php

namespace Tests\Feature\Documents;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Models\ActivityLog;
use App\Models\ApprovalArtifact;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\InAppNotification;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Authorization\RelatedAccess;
use App\Services\Documents\DocumentWorkflow;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    protected const CONNECTION = 'sipanda_ft02_memory';
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('documents');
        $this->assertTrue(app()->environment('testing'));
        $this->configureDatabase();
        DB::connection(static::CONNECTION)->beginTransaction();
        $this->started = true;
        config([
            'sipanda-auth.allowed_email_domains' => ['example.test'], 'cache.default' => 'array',
            'session.driver' => 'array', 'session.connection' => static::CONNECTION,
            'session.lifetime' => 120, 'session.encrypt' => false, 'session.secure' => false,
        ]);
    }

    protected function configureDatabase(): void
    {
        config(['database.default' => static::CONNECTION, 'database.connections.'.static::CONNECTION => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge(static::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $db = DB::connection();
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame(0, Artisan::call('migrate', ['--database' => static::CONNECTION, '--force' => true]), Artisan::output());
    }

    protected function tearDown(): void
    {
        try {
            if ($this->started) {
                $db = DB::connection(static::CONNECTION);
                while ($db->transactionLevel() > 0) { $db->rollBack(); }
                DB::purge(static::CONNECTION);
            }
        } finally { parent::tearDown(); }
    }

    private function asActor(User $actor): void
    {
        $this->actingAs($actor, 'web')->withSession([
            AuthenticationService::LAST_ACTIVITY => now()->getTimestamp(),
            AuthenticationService::AUTHENTICATED_ROLE => $actor->role->value,
        ]);
    }

    private function pdf(string $name = 'original.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }

    private function setupPending(): array
    {
        $owner = User::factory()->pengirim()->create();
        $admin = User::factory()->administrator()->create();
        $head = User::factory()->createActiveBranchHead();
        $doc = Document::factory()->complete()->for($owner, 'owner')->create(['title' => 'Official original']);
        $workflow = app(DocumentWorkflow::class);
        $file = $workflow->upload($owner, $doc->id, $this->pdf());
        $epoch = $workflow->submit($owner, $doc->id, 1);
        return [$owner, $admin, $head, $doc->fresh(), $file, $epoch];
    }

    private function decide(Document $doc, string $action, int $epoch, ?string $notes = null)
    {
        return $this->postJson(route('approvals.decide', ['id' => $doc->id, 'action' => $action]),
            ['expected_history_id' => $epoch, 'notes' => $notes]);
    }

    public function test_admin_and_head_both_decide_first_committed_result_is_final(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->setupPending();
        $this->asActor($admin);
        $this->get(route('approvals.index', $doc->id))->assertOk()->assertSee('Setujui Dokumen')->assertSee('Tolak Dokumen')->assertSee('Minta Revisi');
        $this->decide($doc, 'approve', $epoch->id + 900)->assertConflict();
        $this->decide($doc, 'review', $epoch->id)->assertRedirect();
        $this->assertSame(DocumentStatus::PendingApproval, $doc->fresh()->status);
        $this->decide($doc, 'approve', $epoch->id)->assertRedirect();
        $this->asActor($head);
        $this->decide($doc, 'reject', $epoch->id, 'too late')->assertConflict();
        $this->assertSame(DocumentStatus::Approved, $doc->fresh()->status);
        $decision = $doc->approvalHistories()->where('action', 'approve')->sole();
        $this->assertSame($admin->id, $decision->user_id);
        $this->assertSame($file->id, $decision->attachment_id);
        $this->assertEquals($epoch->metadata_snapshot, $decision->metadata_snapshot);
        $this->assertSame([$owner->id], $decision->notifications()->pluck('user_id')->all());
        $this->assertDatabaseHas('activity_logs', ['document_id' => $doc->id, 'activity' => ActivityType::DocumentApproved->value]);
        $this->assertSame(0, $doc->approvalHistories()->where('action', 'reject')->count());
        $this->get(route('approvals.index'))->assertOk()->assertDontSee('Official original');

        $second = Document::factory()->complete()->for($owner, 'owner')->create();
        $workflow = app(DocumentWorkflow::class);
        $workflow->upload($owner, $second->id, $this->pdf());
        $newEpoch = $workflow->submit($owner, $second->id, 1);
        $this->decide($second, 'reject', $newEpoch->id, '  ')->assertUnprocessable();
        $this->decide($second, 'reject', $newEpoch->id, 'Alasan sah')->assertRedirect();
        $this->assertSame(DocumentStatus::Rejected, $second->fresh()->status);
        $this->asActor($owner);
        $this->get(route('revisions.edit', $second->id))->assertConflict();
        $this->postJson(route('revisions.resubmit', $second->id), ['expected_history_id' => $newEpoch->id, 'expected_version' => 1])->assertConflict();
        $this->patchJson(route('revisions.update', $second->id), ['expected_history_id' => $newEpoch->id, 'title' => 'Tidak boleh'])->assertConflict();
        $this->postJson(route('revisions.upload', $second->id), ['expected_history_id' => $newEpoch->id, 'file' => $this->pdf()])->assertConflict();
    }

    public function test_revision_snapshot_and_new_epoch_isolation(): void
    {
        [$owner, $admin, $head, $doc, $first, $epoch] = $this->setupPending();
        $other = User::factory()->pengirim()->create();
        $this->asActor($head);
        $this->decide($doc, 'request_revision', $epoch->id)->assertUnprocessable();
        $this->decide($doc, 'request_revision', $epoch->id, '<script>note</script>')->assertRedirect();
        $this->get(route('revisions.edit', $doc->id))->assertForbidden();
        $this->asActor($other);
        $this->get(route('revisions.edit', $doc->id))->assertNotFound();
        $this->patchJson(route('revisions.update', $doc->id), ['expected_history_id' => $epoch->id, 'title' => 'Intrusion'])->assertNotFound();
        $this->asActor($owner);
        $this->get(route('revisions.edit', $doc->id))->assertOk()->assertSee('&lt;script&gt;note&lt;/script&gt;', false)->assertDontSee('<script>note</script>', false);
        $this->patchJson(route('revisions.update', $doc->id), ['expected_history_id' => $epoch->id + 100, 'title' => 'stale'])->assertConflict();
        $this->patchJson(route('revisions.update', $doc->id), [
            'expected_history_id' => $epoch->id, 'title' => 'Revised private', 'user_id' => $other->id,
            'status' => 'approved', 'submitted_at' => '2000-01-01',
        ])->assertRedirect();
        $this->assertSame($owner->id, $doc->fresh()->user_id);
        $this->assertSame(DocumentStatus::RevisionRequired, $doc->fresh()->status);
        $this->postJson(route('revisions.resubmit', $doc->id), ['expected_history_id' => $epoch->id, 'expected_version' => 1])->assertUnprocessable();
        $this->post(route('revisions.upload', $doc->id), ['expected_history_id' => $epoch->id, 'file' => $this->pdf('new.pdf')])->assertRedirect();
        $second = $doc->latestUploadedAttachment()->firstOrFail();
        $this->assertSame(2, $second->version);
        $this->asActor($admin);
        $this->get(route('documents.show', $doc->id))->assertOk()->assertSee('Official original')->assertDontSee('Revised private')->assertDontSee('new.pdf');
        $this->get(route('documents.download', $second->id))->assertNotFound();
        $this->get(route('documents.preview', $second->id))->assertNotFound();
        $this->get(route('documents.download', $first->id))->assertOk();
        $this->asActor($owner);
        $this->get(route('documents.download', $second->id))->assertForbidden();
        $this->postJson(route('revisions.resubmit', $doc->id), ['expected_history_id' => $epoch->id, 'expected_version' => 2])->assertRedirect();
        $fresh = $doc->fresh();
        $newEpoch = $fresh->latestSubmittedHistory()->firstOrFail();
        $this->assertSame(DocumentStatus::PendingApproval, $fresh->status);
        $this->assertEquals($doc->submitted_at, $fresh->submitted_at);
        $this->assertSame(ApprovalAction::Resubmit, $newEpoch->action);
        $this->assertSame($second->id, $newEpoch->attachment_id);
        $this->assertSame('Revised private', $newEpoch->metadata_snapshot['title']);
        $this->assertSame('Official original', $epoch->fresh()->metadata_snapshot['title']);
        $this->assertSame(ApprovalAction::Requeue, $fresh->approvalHistories()->latest('id')->firstOrFail()->action);
        $this->assertEqualsCanonicalizing([$admin->id, $head->id], $newEpoch->notifications()->pluck('user_id')->all());
        $this->assertSame(0, $fresh->approvalHistories()->where('action', 'requeue')->firstOrFail()->notifications()->count());
        Storage::disk('documents')->assertExists([$first->file_path, $second->file_path]);
        $this->asActor($admin);
        $this->get(route('documents.show', $doc->id))->assertOk()->assertSee('Revised private')->assertSee('original.pdf')->assertSee('new.pdf');
        $this->decide($doc, 'approve', $epoch->id)->assertConflict();
        $this->decide($doc, 'approve', $newEpoch->id)->assertRedirect();
        $this->assertSame(DocumentStatus::Approved, $fresh->fresh()->status);
    }

    public function test_decision_and_resubmission_atomic_rollback(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->setupPending();
        $this->asActor($admin);
        $counts = fn () => [ApprovalHistory::count(), InAppNotification::count(), ActivityLog::count(), ApprovalArtifact::count()];
        $before = $counts();
        foreach ([InAppNotification::class, ActivityLog::class] as $model) {
            $event = 'eloquent.creating: '.$model;
            Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic FT02 failure'); });
            try { $this->decide($doc, 'approve', $epoch->id)->assertStatus(500); }
            finally { Event::forget($event); }
            $this->assertSame(DocumentStatus::PendingApproval, $doc->fresh()->status);
            $this->assertSame($before, $counts());
        }
        $this->decide($doc, 'request_revision', $epoch->id, 'Improve')->assertRedirect();
        $this->asActor($owner);
        $this->post(route('revisions.upload', $doc->id), ['expected_history_id' => $epoch->id, 'file' => $this->pdf('rev.pdf')])->assertRedirect();
        $before = $counts();
        $event = 'eloquent.creating: '.ActivityLog::class;
        Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic resubmit audit failure'); });
        try {
            $this->postJson(route('revisions.resubmit', $doc->id), ['expected_history_id' => $epoch->id, 'expected_version' => 2])->assertStatus(500);
        } finally { Event::forget($event); }
        $this->assertSame(DocumentStatus::RevisionRequired, $doc->fresh()->status);
        $this->assertSame($epoch->id, $doc->latestSubmittedHistory()->firstOrFail()->id);
        $this->assertSame($before, $counts());
    }

    public function test_role_scope_draft_privacy_notification_ownership_and_real_csrf(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->setupPending();
        $draft = Document::factory()->for($owner, 'owner')->create(['title' => 'Secret draft marker']);
        $this->asActor($owner);
        $this->get(route('approvals.index'))->assertForbidden();
        $this->decide($doc, 'approve', $epoch->id)->assertForbidden();
        $this->asActor($admin);
        $this->get(route('approvals.index'))->assertOk()->assertDontSee('Secret draft marker');
        $this->get(route('approvals.index', $draft->id))->assertNotFound();
        $this->decide($draft, 'approve', $epoch->id)->assertNotFound();
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken {
            protected function runningUnitTests(): bool { return false; }
        });
        $this->decide($doc, 'approve', $epoch->id)->assertStatus(419);
        $token = 'synthetic-csrf-token-ft02';
        $this->withSession(['_token' => $token]);
        $this->postJson(route('approvals.decide', ['id' => $doc->id, 'action' => 'approve']), [
            'expected_history_id' => $epoch->id, '_token' => $token,
        ])->assertRedirect();
        $decision = $doc->approvalHistories()->where('action', 'approve')->sole();
        $notice = $decision->notifications()->sole();
        $this->assertTrue(RelatedAccess::notifications($owner)->whereKey($notice->id)->exists());
        $this->assertFalse(RelatedAccess::notifications($admin)->whereKey($notice->id)->exists());
        $this->assertFalse(RelatedAccess::notifications($head)->whereKey($notice->id)->exists());
    }
}
