<?php

namespace Tests\Feature\Documents;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Models\ActivityLog;
use App\Models\ApprovalArtifact;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\InAppNotification;
use App\Models\User;
use App\Services\ApprovalArtifacts\ArtifactFailure;
use App\Services\ApprovalArtifacts\ArtifactRenderer;
use App\Services\ApprovalArtifacts\ArtifactWorker;
use App\Services\Auth\AuthenticationService;
use App\Services\Documents\ApprovalCommand;
use App\Services\Documents\DocumentWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApprovalArtifactWorkflowTest extends TestCase
{
    protected const CONNECTION = 'sipanda_ft02b_memory';
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->assertTrue(app()->environment('testing'));
        $this->configureDatabase();
        DB::connection(static::CONNECTION)->beginTransaction();
        $this->started = true;
        config(['sipanda-auth.allowed_email_domains' => ['example.test'], 'app.url' => 'http://127.0.0.1:8091',
            'cache.default' => 'array', 'session.driver' => 'array', 'session.secure' => false,
            'session.connection' => static::CONNECTION, 'session.lifetime' => 120]);
        Storage::fake('documents');
        Storage::fake('approval-artifacts');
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
        $this->assertSame(0, Artisan::call('migrate', ['--database' => static::CONNECTION, '--force' => true]), Artisan::output());
        $this->assertSame(11, $db->table('migrations')->count());
        $this->assertTrue(Schema::hasTable('approval_artifacts'));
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

    private function actor(User $actor): void
    {
        $this->actingAs($actor, 'web')->withSession([
            AuthenticationService::LAST_ACTIVITY => now()->getTimestamp(),
            AuthenticationService::AUTHENTICATED_ROLE => $actor->role->value,
        ]);
    }

    private function pending(?UploadedFile $upload = null, ?array $users = null): array
    {
        [$owner, $admin, $head] = $users ?? [User::factory()->pengirim()->create(),
            User::factory()->administrator()->create(), User::factory()->createActiveBranchHead()];
        $document = Document::factory()->complete()->for($owner, 'owner')->create(['title' => '<script>QA official</script>']);
        $workflow = app(DocumentWorkflow::class);
        $file = $workflow->upload($owner, $document->id, $upload ??
            UploadedFile::fake()->createWithContent('original.pdf', \Database\Factories\DocumentScenario::pdf()));
        $epoch = $workflow->submit($owner, $document->id, 1);
        return [$owner, $admin, $head, $document, $file, $epoch];
    }

    private function approve(User $actor, Document $doc, ApprovalHistory $epoch): ApprovalArtifact
    {
        $history = app(ApprovalCommand::class)->execute($actor, $doc->id, ApprovalAction::Approve, $epoch->id);
        return ApprovalArtifact::query()->where('approval_history_id', $history->id)->sole();
    }

    private function renderer(bool $fail = false, ?\Closure $hook = null): ArtifactRenderer
    {
        // Deliberately fake rendering ONLY for transaction/scope tests; real
        // three-format integration is separately opt-in and mandatory in batch QA.
        return new class($fail, $hook) implements ArtifactRenderer {
            public int $calls = 0;
            public array $manifest = [];
            public function __construct(public bool $fail, private ?\Closure $hook) {}
            public function assertConfigured(): void {}
            public function render(string $directory): void
            {
                $this->calls++;
                $this->manifest = json_decode(file_get_contents($directory.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
                if ($this->hook) { ($this->hook)(); }
                if ($this->fail) { throw new ArtifactFailure('render_failed'); }
                file_put_contents($directory.'/final.pdf', \Database\Factories\DocumentScenario::pdf()."\n% synthetic fake-render result\n");
            }
        };
    }

    public function test_atomic_request_exact_snapshot_final_scope_and_integrity(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->pending();
        $original = Storage::disk('documents')->get($file->file_path);
        $artifact = $this->approve($admin, $doc, $epoch);
        $this->assertSame(DocumentStatus::Approved, $doc->fresh()->status);
        $this->assertSame(ApprovalArtifact::PENDING, $artifact->state);
        $this->assertSame(hash('sha256', $original), $artifact->source_sha256);
        $this->assertSame($file->id, $artifact->history->attachment_id);
        $this->assertSame(1, ApprovalArtifact::count());
        $this->actor($owner);
        $this->get(route('documents.show', $doc->id))->assertOk()->assertSee('menunggu pemrosesan otomatis')->assertDontSee('Unduh PDF final');
        $this->get(route('approval-artifacts.download', $artifact->verification_id))->assertNotFound();
        $this->get(route('documents.download', $file->id))->assertForbidden();
        $snapshotName = $admin->name;
        $admin->forceFill(['name' => 'Changed after approval'])->save();
        $renderer = $this->renderer();
        $worker = new ArtifactWorker($renderer);
        $this->assertTrue($worker->runOne());
        $this->assertFalse($worker->runOne());
        $this->assertSame(1, $renderer->calls);
        $artifact->refresh();
        $this->assertSame(ApprovalArtifact::READY, $artifact->state);
        $this->assertSame($snapshotName, $renderer->manifest['actor']);
        $this->assertSame($epoch->metadata_snapshot['title'], $renderer->manifest['title']);
        $this->assertSame($artifact->source_sha256, $renderer->manifest['source_sha256']);
        $this->assertSame('http://127.0.0.1:8091/approval-verification/'.$artifact->verification_id, $renderer->manifest['verification_url']);
        $bytes = Storage::disk('approval-artifacts')->get($artifact->private_path);
        $this->assertSame(hash('sha256', $bytes), $artifact->final_sha256);
        $this->assertSame($original, Storage::disk('documents')->get($file->file_path));
        $this->assertSame(1, $doc->attachments()->count());
        $verify = route('approval-artifacts.verify', $artifact->verification_id);
        $download = route('approval-artifacts.download', $artifact->verification_id);
        $this->get($verify)->assertOk()->assertSee('&lt;script&gt;QA official&lt;/script&gt;', false)->assertDontSee('<script>QA official</script>', false);
        $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'attachment; filename="SIPANDA-final-'.$artifact->id.'.pdf"');
        $this->actor($head);
        $this->get($verify)->assertOk();
        $this->actor(User::factory()->pengirim()->create());
        $this->get($verify)->assertNotFound();
        $this->get($download)->assertNotFound();
        $this->get(route('approval-artifacts.preview', $artifact->verification_id))->assertNotFound();
        $this->actor($owner);
        Storage::disk('approval-artifacts')->put($artifact->private_path, str_repeat('x', strlen($bytes)));
        $this->get($verify)->assertNotFound();
        $this->get($download)->assertNotFound();
        $this->assertFalse($worker->retry($artifact->verification_id));
    }

    public function test_registration_failure_rolls_back_decision_and_reject_revision_never_register(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->pending();
        $this->actor($admin);
        $event = 'eloquent.creating: '.ApprovalArtifact::class;
        $counts = fn () => [ApprovalHistory::count(), InAppNotification::count(), ActivityLog::count(), ApprovalArtifact::count()];
        $before = $counts();
        Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic registration failure'); });
        try {
            $this->postJson(route('approvals.decide', ['id' => $doc->id, 'action' => 'approve']),
                ['expected_history_id' => $epoch->id])->assertStatus(500);
        } finally { Event::forget($event); }
        $this->assertSame($before, $counts());
        $this->assertSame(DocumentStatus::PendingApproval, $doc->fresh()->status);
        app(ApprovalCommand::class)->execute($admin, $doc->id, ApprovalAction::RequestRevision, $epoch->id, 'QA revision');
        $this->assertSame(0, ApprovalArtifact::count());
        [, , , $other, , $otherEpoch] = $this->pending(null, [$owner, $admin, $head]);
        app(ApprovalCommand::class)->execute($head, $other->id, ApprovalAction::Reject, $otherEpoch->id, 'QA reject');
        $this->assertSame(0, ApprovalArtifact::count());
    }

    public function test_bounded_failure_retry_and_source_tamper_never_changes_approval(): void
    {
        [$owner, $admin, $head, $doc, $file, $epoch] = $this->pending();
        $artifact = $this->approve($head, $doc, $epoch);
        $renderer = $this->renderer(true);
        $worker = new ArtifactWorker($renderer);
        for ($n = 1; $n <= 3; $n++) {
            $this->assertTrue($worker->runOne());
            $artifact->refresh();
            $this->assertSame($n, $artifact->attempt_count);
            $this->assertSame('render_failed', $artifact->failure_code);
            $this->assertSame($n === 3 ? ApprovalArtifact::FAILED : ApprovalArtifact::PENDING, $artifact->state);
            $this->assertFalse($worker->runOne());
            $this->travel(31*$n)->seconds();
        }
        $this->assertSame(DocumentStatus::Approved, $doc->fresh()->status);
        $this->assertSame(1, $doc->approvalHistories()->where('action', 'approve')->count());
        $this->assertSame(1, $artifact->history->notifications()->count());
        $this->assertSame([], Storage::disk('approval-artifacts')->allFiles());
        $this->assertTrue($worker->retry($artifact->verification_id));
        $renderer->fail = false;
        $this->assertTrue($worker->runOne());
        $this->assertSame(ApprovalArtifact::READY, $artifact->fresh()->state);
        $this->assertSame(1, ActivityLog::query()->where('activity', ActivityType::ApprovalArtifactReady->value)->count());

        [, , , $other, $otherFile, $otherEpoch] = $this->pending(null, [$owner, $admin, $head]);
        $tampered = $this->approve($admin, $other, $otherEpoch);
        $bytes = Storage::disk('documents')->get($otherFile->file_path);
        Storage::disk('documents')->put($otherFile->file_path, substr($bytes, 0, -1).'X');
        $calls = $renderer->calls;
        $this->assertTrue($worker->runOne());
        $this->assertSame('source_mismatch', $tampered->fresh()->failure_code);
        $this->assertSame($calls, $renderer->calls);
        $this->assertSame(DocumentStatus::Approved, $other->fresh()->status);
        $this->travelBack();
    }

    public function test_expired_lease_cannot_publish_and_ready_audit_failure_removes_unreferenced_output(): void
    {
        [, $admin, , $doc, , $epoch] = $this->pending();
        $artifact = $this->approve($admin, $doc, $epoch);
        $renderer = $this->renderer(false, function () use ($artifact): void {
            // Simulate a competing claim already holding a new token.
            DB::table('approval_artifacts')->where('id', $artifact->id)->update([
                'lease_token' => str_repeat('c', 48), 'lease_until' => now()->addSecond(),
            ]);
        });
        $worker = new ArtifactWorker($renderer);
        $this->assertTrue($worker->runOne());
        $this->assertSame(ApprovalArtifact::PROCESSING, $artifact->fresh()->state);
        $this->assertSame([], Storage::disk('approval-artifacts')->allFiles());
        $this->travel(2)->seconds();
        $event = 'eloquent.creating: '.ActivityLog::class;
        Event::listen($event, static function (ActivityLog $log): void {
            if ($log->activity === ActivityType::ApprovalArtifactReady) { throw new \RuntimeException('QA ready audit failed'); }
        });
        $worker = new ArtifactWorker($this->renderer());
        try { $this->assertTrue($worker->runOne()); } finally { Event::forget($event); }
        $this->assertSame(ApprovalArtifact::PENDING, $artifact->fresh()->state);
        $this->assertSame([], Storage::disk('approval-artifacts')->allFiles());
        $this->assertSame(DocumentStatus::Approved, $doc->fresh()->status);
        $this->travelBack();
    }


    public function test_unique_history_and_reference_and_immutable_ready_identity(): void
    {
        [, $admin, , $doc, , $epoch] = $this->pending();
        $artifact = $this->approve($admin, $doc, $epoch);
        $row = $artifact->getAttributes();
        unset($row['id']);
        $row['verification_id'] = str_repeat('b', 48);
        try {
            DB::table('approval_artifacts')->insert($row);
            $this->fail('Duplicate approval request accepted.');
        } catch (\Illuminate\Database\QueryException) { $this->assertTrue(true); }
        $this->assertSame(1, ApprovalArtifact::count());
        $worker = new ArtifactWorker($this->renderer());
        $this->assertTrue($worker->runOne());
        $artifact->refresh();
        $this->expectException(\LogicException::class);
        $artifact->forceFill(['state' => ApprovalArtifact::PENDING])->save();
    }

    public function test_real_renderer_offline_pdf_docx_xlsx(): void
    {
        if (getenv('SIPANDA_FT02B_REAL_RENDERER') !== '1') { $this->markTestSkipped('Real renderer QA requires explicit configuration and fixtures.'); }
        $fixtureRoot = getenv('SIPANDA_FT02B_FIXTURES');
        $this->assertIsString($fixtureRoot);
        $users = [User::factory()->pengirim()->create(), User::factory()->administrator()->create(), User::factory()->createActiveBranchHead()];
        foreach (['QA-PDF.pdf', 'QA-DOCX.docx', 'QA-XLSX.xlsx'] as $index => $name) {
            $path = $fixtureRoot.DIRECTORY_SEPARATOR.$name;
            $this->assertFileExists($path);
            $originalHash = hash_file('sha256', $path);
            [$owner, $admin, $head, $doc, $file, $epoch] = $this->pending(new UploadedFile($path, $name, null, null, true), $users);
            $artifact = $this->approve($index === 1 ? $head : $admin, $doc, $epoch);
            $this->assertTrue(app(ArtifactWorker::class)->runOne());
            $artifact->refresh();
            $this->assertSame(ApprovalArtifact::READY, $artifact->state, (string) $artifact->failure_code);
            $this->assertSame($originalHash, $artifact->source_sha256);
            $this->assertSame($originalHash, hash('sha256', Storage::disk('documents')->get($file->file_path)));
            $this->assertSame($artifact->final_sha256, hash('sha256', Storage::disk('approval-artifacts')->get($artifact->private_path)));
            $this->actor($owner);
            $this->get(route('approval-artifacts.verify', $artifact->verification_id))->assertOk();
            $this->get(route('approval-artifacts.download', $artifact->verification_id))->assertOk();
        }
    }
}
