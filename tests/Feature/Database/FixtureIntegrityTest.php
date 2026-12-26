<?php

namespace Tests\Feature\Database;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\DocumentCategory;
use App\Models\InAppNotification;
use App\Models\User;
use App\Support\Database\InitialAccountProvisioner;
use Database\Factories\DocumentScenario;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class FixtureIntegrityTest extends TestCase
{
    protected const CONNECTION = 'sipanda_db03_memory';
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureDatabase();
        $this->started = true;
        Storage::fake('documents');
        DB::connection(static::CONNECTION)->beginTransaction();
    }

    protected function configureDatabase(): void
    {
        config([
            'database.default' => static::CONNECTION,
            'database.connections.'.static::CONNECTION => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge(static::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $db = DB::connection(static::CONNECTION);
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame(1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame(0, Artisan::call('migrate', ['--database' => static::CONNECTION, '--force' => true]), Artisan::output());
    }

    protected function tearDown(): void
    {
        try {
            if ($this->started) {
                $db = DB::connection(static::CONNECTION);
                while ($db->transactionLevel() > 0) {
                    $db->rollBack();
                }
                DB::purge(static::CONNECTION);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function demo(): void
    {
        (new DevelopmentSeeder)->run();
    }

    private function counts(): array
    {
        return [User::count(), DocumentCategory::count(), Document::count(), DocumentAttachment::count(),
            ApprovalHistory::count(), InAppNotification::count(), ActivityLog::count()];
    }

    public function test_default_seeder_never_creates_users(): void
    {
        (new DatabaseSeeder)->run();
        $this->assertSame([0,0,0,0,0,0,0], $this->counts());
    }

    public function test_all_seven_factories_and_seed_idempotence(): void
    {
        $this->demo();
        $this->assertSame([3,2,6,6,15,10,26], $this->counts());
        $before = User::orderBy('id')->pluck('password','id')->all();
        $this->demo();
        $this->assertSame([3,2,6,6,15,10,26], $this->counts());
        $this->assertSame($before, User::orderBy('id')->pluck('password','id')->all());
        $this->assertSame(1, User::query()->activeBranchHeads()->count());
        $this->assertSame(2, DocumentCategory::where('name','Kategori Simulasi DB-03')->count());
        foreach (DocumentAttachment::all() as $file) {
            $this->assertSame(strlen(DocumentScenario::pdf()), $file->file_size);
            $this->assertSame(DocumentScenario::pdf(), Storage::disk('documents')->get($file->file_path));
        }
    }

    public function test_six_scenarios_keep_consistent_status_history_versions_and_actors(): void
    {
        $this->demo();
        foreach (DocumentStatus::cases() as $status) {
            $doc = Document::where('document_number', 'DB03-DEMO-'.$status->value)->sole();
            $events = $doc->approvalHistories()->orderBy('id')->get();
            if ($status === DocumentStatus::Draft) {
                $this->assertNull($doc->title);
                $this->assertNull($doc->category_id);
                $this->assertNull($doc->document_date);
                $this->assertNull($doc->submitted_at);
                $this->assertCount(0, $events);
                continue;
            }
            $this->assertNotNull($doc->submitted_at);
            $current = DocumentStatus::Draft;
            foreach ($events as $event) {
                $this->assertSame($current, $event->previous_status);
                $this->assertSame($doc->id, $event->attachment->document_id);
                $this->assertSame($event->actor->role, $event->actor_role_snapshot);
                if ($event->action === ApprovalAction::Review) {
                    $this->assertSame($current, $event->new_status);
                    $this->assertSame(0, $event->notifications()->count());
                } else {
                    $this->assertTrue($current->allowsTransitionTo($event->new_status));
                }
                if (in_array($event->action, [ApprovalAction::Reject, ApprovalAction::RequestRevision], true)) {
                    $this->assertNotEmpty($event->notes);
                }
                $current = $event->new_status;
            }
            $this->assertSame($current, $doc->status);
            $this->assertSame($status === DocumentStatus::Resubmitted ? DocumentStatus::PendingApproval : $status, $doc->status);
            $this->assertSame($status === DocumentStatus::Resubmitted ? 2 : 1, $doc->latestSubmittedHistory->attachment->version);
            if ($status === DocumentStatus::Resubmitted) {
                $this->assertSame([1,2], $doc->attachments()->orderBy('version')->pluck('version')->all());
                $this->assertSame(ApprovalAction::Requeue, $events->last()->action);
                $this->assertSame(ApprovalAction::Resubmit, $doc->latestSubmittedHistory->action);
                $this->assertSame(0, $events->last()->notifications()->count());
            }
        }
        $this->assertSame(0, Document::where('status', DocumentStatus::Resubmitted->value)->count());
    }

    public function test_notification_recipients_and_audit(): void
    {
        $this->demo();
        foreach (InAppNotification::with('approvalHistory.document')->get() as $notification) {
            $event = $notification->approvalHistory;
            $expected = in_array($event->action, [ApprovalAction::Submit, ApprovalAction::Resubmit], true)
                ? User::resolveActiveBranchHead()->id : $event->document->user_id;
            $this->assertSame($expected, $notification->user_id);
        }
        $this->assertTrue(ActivityLog::where('activity', 'document_resubmitted')->exists());
    }

    public function test_demo_refuses_nonempty_unrelated_database(): void
    {
        User::factory()->create();
        $this->expectException(RuntimeException::class);
        $this->demo();
    }

    public function test_database_rejects_cross_document_history(): void
    {
        $this->demo();
        $row = ApprovalHistory::firstOrFail()->getAttributes();
        unset($row['id']);
        $row['document_id'] = Document::where('id','<>',$row['document_id'])->firstOrFail()->id;
        $this->expectException(QueryException::class);
        DB::table('approval_histories')->insert($row);
    }

    public function test_database_rejects_duplicate_version(): void
    {
        $this->demo();
        $row = DocumentAttachment::firstOrFail()->getAttributes();
        unset($row['id']);
        $row['file_path'] = 'duplicate-test.pdf';
        $this->expectException(QueryException::class);
        DB::table('document_attachments')->insert($row);
    }

    public function test_database_rejects_duplicate_notification_and_restricts_delete(): void
    {
        $this->demo();
        $row = InAppNotification::firstOrFail()->getAttributes();
        unset($row['id']);
        try {
            DB::table('notifications')->insert($row);
            $this->fail('Duplicate notification accepted.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', Document::firstOrFail()->user_id)->delete();
    }


    public function test_factory_default_is_unprovisioned_and_head_state_is_inactive(): void
    {
        $user = User::factory()->create();
        $head = User::factory()->kepalaCabang()->create();
        $this->assertNull($user->role);
        $this->assertFalse($user->is_active);
        $this->assertFalse($head->is_active);
        $this->assertSame(UserRole::KepalaCabang, $head->role);
        $this->assertStringEndsWith('@example.test', $user->email);
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_unique_email_and_path_constraints(): void
    {
        $this->demo();
        $user = User::firstOrFail()->getAttributes();
        unset($user['id']);
        try {
            DB::table('users')->insert($user);
            $this->fail('Duplicate email accepted.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        $file = DocumentAttachment::firstOrFail()->getAttributes();
        unset($file['id']);
        $file['version'] = 99;
        $this->expectException(QueryException::class);
        DB::table('document_attachments')->insert($file);
    }

    public function test_production_seeder_guard_precedes_any_writes(): void
    {
        $old = $this->app['env'];
        $this->app->instance('env', 'production');
        try {
            try {
                $this->demo();
                $this->fail('Production seeder accepted.');
            } catch (RuntimeException) {
                $this->assertSame([0,0,0,0,0,0,0], $this->counts());
            }
        } finally {
            $this->app->instance('env', $old);
        }
    }

    public function test_initial_provisioning_has_no_default_or_takeover(): void
    {
        config(['sipanda-auth.allowed_email_domains' => ['example.test']]);
        if (DB::connection()->getDriverName() !== 'sqlite') {
            // Actual command is deliberately forbidden on sipanda_testing.
            $this->expectException(RuntimeException::class);
            (new InitialAccountProvisioner)->create('Test','head@example.test','example.test',UserRole::KepalaCabang,'Synthetic-Only-123','Synthetic-Only-123');
            return;
        }
        $service = new InitialAccountProvisioner;
        $password = 'Synthetic-Only-123';
        $admin = $service->create('Admin','ADMIN@example.test','example.test',UserRole::Administrator,$password,$password);
        $head = $service->create('Head','head@example.test','example.test',UserRole::KepalaCabang,$password,$password);
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertTrue(Hash::check($password, $head->password));
        $this->assertSame($head->id, User::resolveActiveBranchHead()->id);
        foreach ([['admin@example.test', UserRole::Administrator], ['another@example.test', UserRole::KepalaCabang]] as [$email,$role]) {
            try {
                $service->create('Duplicate',$email,'example.test',$role,$password,$password);
                $this->fail('Unsafe provisioning accepted.');
            } catch (RuntimeException) {
                $this->assertSame(2, User::count());
            }
        }
    }
    public function test_provisioning_rejects_unapproved_domain_before_writes(): void
    {
        $service = new InitialAccountProvisioner;
        $before = $this->counts();
        foreach ([[], ['approved.example.test']] as $domains) {
            config(['sipanda-auth.allowed_email_domains' => $domains]);
            try {
                $service->create('Synthetic','head@example.test','example.test',UserRole::KepalaCabang,'Synthetic-Only-123','Synthetic-Only-123');
                $this->fail('Unapproved domain accepted.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('configured approved company domain', $exception->getMessage());
                $this->assertSame($before, $this->counts());
            }
        }
    }
}
