<?php

namespace Tests\Feature\FastTrack;

use App\Enums\ActivityType;
use App\Enums\DocumentStatus;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\InAppNotification;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class Ft03Ft04FeatureTest extends TestCase
{
    private const CONNECTION = 'sipanda_fast_track_memory';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'database.default' => self::CONNECTION,
            'database.connections.'.self::CONNECTION => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
            ],
            'sipanda-auth.allowed_email_domains' => ['example.test'],
            'session.driver' => 'array', 'session.connection' => self::CONNECTION,
            'session.secure' => false,
        ]);
        DB::purge(self::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        Artisan::call('migrate', ['--database' => self::CONNECTION, '--force' => true]);
        $this->app['db']->connection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        while (DB::connection()->transactionLevel() > 0) {
            DB::connection()->rollBack();
        }
        DB::purge(self::CONNECTION);
        parent::tearDown();
    }

    private function act(User $actor): void
    {
        $this->actingAs($actor, 'web')->withSession([
            AuthenticationService::LAST_ACTIVITY => now()->getTimestamp(),
            AuthenticationService::AUTHENTICATED_ROLE => $actor->role->value,
        ]);
    }

    public function test_dashboard_and_notification_authorization_and_read_state(): void
    {
        $owner = User::factory()->pengirim()->create();
        $other = User::factory()->pengirim()->create();
        $head = User::factory()->createActiveBranchHead();
        $document = Document::factory()->pendingApproval($head)->for($owner, 'owner')->create();
        $history = $document->approvalHistories()->whereIn('action', ['submit', 'resubmit'])->sole();
        $notification = new InAppNotification;
        $notification->forceFill([
            'user_id' => $owner->id,
            'approval_history_id' => $history->id,
            'title' => 'Menunggu persetujuan',
            'message' => 'Dokumen menunggu persetujuan.',
            'created_at' => now(),
        ])->save();
        $foreign = new InAppNotification;
        $foreign->forceFill([
            'user_id' => $other->id,
            'approval_history_id' => $history->id,
            'title' => 'Notifikasi lain',
            'message' => 'Tidak boleh dibaca.',
            'created_at' => now(),
        ])->save();

        $this->act($owner);
        $this->get(route('dashboard'))->assertRedirect(route('dashboard.pengirim'));
        $this->get(route('dashboard.pengirim'))->assertOk()->assertSee('Dashboard Pengirim');
        $this->get(route('notifications.index'))->assertOk()->assertSee('Menunggu persetujuan');
        $this->patch(route('notifications.read', $foreign->id))->assertNotFound();
        $this->patch(route('notifications.read', $notification->id))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_search_filters_report_export_and_activity_log_are_role_scoped(): void
    {
        $owner = User::factory()->pengirim()->create();
        $admin = User::factory()->administrator()->create();
        $head = User::factory()->createActiveBranchHead();
        $category = DocumentCategory::factory()->create(['name' => 'Keuangan']);
        $document = Document::factory()->approved($head)->for($owner, 'owner')->create([
            'category_id' => $category->id,
            'title' => 'Laporan Rahasia',
            'document_number' => 'SIP-2026-001',
        ]);
        $log = new ActivityLog;
        $log->forceFill([
            'user_id' => $admin->id,
            'activity' => ActivityType::DocumentApproved,
            'description' => 'Dokumen disetujui.',
            'actor_name_snapshot' => $admin->name,
            'actor_role_snapshot' => $admin->role,
            'document_id' => $document->id,
            'created_at' => now(),
        ])->save();

        $this->act($admin);
        $this->get(route('documents.index', ['q' => 'SIP-2026-001', 'status' => 'approved']))
            ->assertOk()->assertSee('Laporan Rahasia');
        $this->get(route('documents.reports', ['category_id' => $category->id]))
            ->assertOk()->assertSee('Laporan Rahasia');
        $this->get(route('documents.reports.export', ['category_id' => $category->id]))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('sipanda-laporan-'.now()->format('Ymd-His').'.csv');
        $this->get(route('activity-logs.index', ['q' => 'disetujui']))
            ->assertOk()->assertSee('Dokumen disetujui.');

        $this->act($owner);
        $this->get(route('activity-logs.index'))->assertForbidden();
    }

    public function test_head_documents_inbox_uses_refined_table_and_review_action(): void
    {
        $owner = User::factory()->pengirim()->create();
        $head = User::factory()->createActiveBranchHead();
        $document = Document::factory()->pendingApproval($head)->for($owner, 'owner')->create([
            'title' => 'Surat Persetujuan Cabang',
            'document_number' => 'SIP-2026-UI',
        ]);

        $this->act($head);
        $this->get(route('documents.index'))
            ->assertOk()
            ->assertSee('Dokumen Masuk')
            ->assertSee('Kelola dan tinjau dokumen yang diajukan untuk persetujuan.')
            ->assertSee('Surat Persetujuan Cabang')
            ->assertSee('SIP-2026-UI')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee(route('documents.show', $document->id), false)
            ->assertSee(route('approvals.index', $document->id), false);
    }
}
