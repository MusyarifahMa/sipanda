<?php

namespace Tests\Feature\Database;

use App\Enums\ActivityType;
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
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\MultipleRecordsFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

/**
 * DB-02 tests cannot migrate the project's normal/default database.
 * Each test creates a dedicated SQLite :memory: connection and explicitly
 * passes its name to Artisan migrations. No RefreshDatabase/migrate:fresh.
 */
class SchemaFoundationTest extends TestCase
{
    private const CONNECTION = 'sipanda_db02_memory';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => self::CONNECTION,
            'database.connections.'.self::CONNECTION => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge(self::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $connection = DB::connection(self::CONNECTION);
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());
        $this->assertSame(1, (int) $connection->selectOne('PRAGMA foreign_keys')->foreign_keys);
    }

    protected function tearDown(): void
    {
        DB::purge(self::CONNECTION);
        parent::tearDown();
    }

    private function migrate(array $options = []): void
    {
        $this->assertSame(':memory:', DB::connection(self::CONNECTION)->getDatabaseName());
        $code = Artisan::call('migrate', [
            '--database' => self::CONNECTION,
            '--force' => true,
            ...$options,
        ]);
        $this->assertSame(0, $code, Artisan::output());
    }

    private function baseline(): void
    {
        $this->migrate(['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
        ]]);
    }

    private function user(string $email, ?UserRole $role = UserRole::Pengirim, bool $active = true): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Synthetic Test User', 'email' => $email,
            'password' => 'synthetic-test-password', 'role' => $role, 'is_active' => $active,
        ])->save();

        return $user;
    }

    private function draft(User $owner): Document
    {
        $document = new Document;
        $document->owner()->associate($owner);
        $document->save();

        return $document;
    }

    private function attachment(Document $document, User $owner, int $version = 1, ?string $path = null): DocumentAttachment
    {
        $file = new DocumentAttachment;
        $file->forceFill([
            'document_id' => $document->id, 'uploaded_by' => $owner->id, 'version' => $version,
            'original_name' => 'test.pdf', 'stored_name' => 'synthetic-'.$version.'.pdf',
            'file_path' => $path ?? 'synthetic/'.$document->id.'/'.$version.'.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 1024,
        ])->save();

        return $file;
    }

    private function history(Document $document, DocumentAttachment $file, User $actor, ApprovalAction $action = ApprovalAction::Submit, DocumentStatus $from = DocumentStatus::Draft, DocumentStatus $to = DocumentStatus::PendingApproval): ApprovalHistory
    {
        $history = new ApprovalHistory;
        $history->forceFill([
            'document_id' => $document->id, 'user_id' => $actor->id, 'attachment_id' => $file->id,
            'action' => $action, 'previous_status' => $from, 'new_status' => $to,
            'actor_name_snapshot' => $actor->name, 'actor_role_snapshot' => $actor->role,
            'metadata_snapshot' => ['title' => 'Synthetic'],
        ])->save();

        return $history;
    }

    private function notification(User $recipient, ApprovalHistory $history): InAppNotification
    {
        $notification = new InAppNotification;
        $notification->forceFill([
            'user_id' => $recipient->id, 'approval_history_id' => $history->id,
            'title' => 'Synthetic', 'message' => 'Test event',
        ])->save();

        return $notification;
    }

    public function test_additive_upgrade_preserves_existing_users_and_framework_tables(): void
    {
        $this->baseline();
        $hash = Hash::make('synthetic-legacy-password');
        $id = DB::table('users')->insertGetId([
            'name' => 'Legacy synthetic', 'email' => 'legacy@example.test', 'password' => $hash,
        ]);
        $this->migrate();

        $row = DB::table('users')->find($id);
        $this->assertSame($hash, $row->password);
        $this->assertSame('legacy@example.test', $row->email);
        $this->assertNull($row->role);
        $this->assertFalse(User::findOrFail($id)->is_active);
        foreach (['users','sessions','password_reset_tokens','cache','cache_locks','jobs','job_batches','failed_jobs','document_categories','documents','document_attachments','approval_histories','notifications','activity_logs','approval_artifacts'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_reverse_migration_on_disposable_connection_preserves_baseline(): void
    {
        $this->baseline();
        $this->migrate();
        $this->assertSame(0, Artisan::call('migrate:rollback', [
            '--database' => self::CONNECTION, '--step' => 8, '--force' => true,
        ]), Artisan::output());
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasTable('documents'));
        $this->assertFalse(Schema::hasTable('activity_logs'));
        $this->assertFalse(Schema::hasTable('approval_artifacts'));
        $this->migrate();
        $this->assertTrue(Schema::hasTable('documents'));
    }

    public function test_partial_draft_nullable_and_duplicate_category_names_allowed(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $first = DocumentCategory::create(['name' => 'Repeated']);
        $second = DocumentCategory::create(['name' => 'Repeated']);
        $this->assertNotSame($first->id, $second->id);
        $document = $this->draft($owner)->refresh();
        $this->assertSame(DocumentStatus::Draft, $document->status);
        $this->assertNull($document->title);
        $this->assertNull($document->category_id);
        $this->assertNull($document->document_date);
        $this->assertNull($document->submitted_at);
        $this->assertSame($owner->id, $document->owner->id);
        $this->assertNull($document->category);
        $this->assertFalse($document->isFillable('status'));
        $this->assertFalse($document->isFillable('user_id'));
        $this->assertFalse($owner->isFillable('role'));
        $this->assertFalse($owner->isFillable('is_active'));
    }

    public function test_active_head_resolver_requires_exactly_one(): void
    {
        $this->migrate();
        $this->user('inactive@example.test', UserRole::KepalaCabang, false);
        $this->user('admin@example.test', UserRole::Administrator);
        try {
            User::resolveActiveBranchHead();
            $this->fail('Missing active head must fail closed.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }

        $head = $this->user('head@example.test', UserRole::KepalaCabang);
        $this->assertSame($head->id, User::resolveActiveBranchHead()->id);
        $this->user('duplicate-head@example.test', UserRole::KepalaCabang);

        $this->expectException(MultipleRecordsFoundException::class);
        User::resolveActiveBranchHead();
    }

    public function test_uploaded_version_and_submitted_version_are_distinct(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $head = $this->user('head@example.test', UserRole::KepalaCabang);
        $document = $this->draft($owner);
        $v1 = $this->attachment($document, $owner);
        $submitted = $this->history($document, $v1, $owner);
        $v2 = $this->attachment($document, $owner, 2);
        $this->history($document, $v1, $head, ApprovalAction::Review, DocumentStatus::PendingApproval, DocumentStatus::PendingApproval);
        $loaded = Document::with(['latestSubmittedHistory.attachment', 'latestUploadedAttachment'])->findOrFail($document->id);
        $this->assertSame($submitted->id, $loaded->latestSubmittedHistory->id);
        $this->assertSame($v1->id, $loaded->latestSubmittedHistory->attachment->id);
        $this->assertSame($v2->id, $loaded->latestUploadedAttachment->id);
        $this->assertSame(2, $owner->uploadedAttachments()->count());
        $this->assertArrayNotHasKey('file_path', $v1->toArray());
        $this->assertSame(['title' => 'Synthetic'], $submitted->refresh()->metadata_snapshot);
    }

    public function test_composite_foreign_key_rejects_cross_document_history(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $a = $this->draft($owner);
        $b = $this->draft($owner);
        $file = $this->attachment($a, $owner);
        $this->expectException(QueryException::class);
        $this->history($b, $file, $owner);
    }

    public function test_version_is_unique_per_document(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $a = $this->draft($owner);
        $b = $this->draft($owner);
        $this->attachment($a, $owner, 1);
        $this->attachment($b, $owner, 1);
        $this->expectException(QueryException::class);
        $this->attachment($a, $owner, 1, 'different/path.pdf');
    }

    public function test_file_path_is_unique_across_documents(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $this->attachment($this->draft($owner), $owner, 1, 'same/path.pdf');
        $this->expectException(QueryException::class);
        $this->attachment($this->draft($owner), $owner, 1, 'same/path.pdf');
    }

    public function test_restrict_fk_preserves_referenced_users(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $this->draft($owner);
        $owner->is_active = false;
        $owner->save();
        $this->assertFalse($owner->refresh()->is_active);
        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $owner->id)->delete();
    }

    public function test_notification_relations_and_read_state(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $head = $this->user('head@example.test', UserRole::KepalaCabang);
        $document = $this->draft($owner);
        $history = $this->history($document, $this->attachment($document, $owner), $owner);
        $notification = $this->notification($head, $history);
        $this->assertSame(1, $head->inAppNotifications()->unread()->count());
        $this->assertSame($history->id, $notification->approvalHistory->id);
        $this->assertSame($head->id, $notification->recipient->id);
        $notification->read_at = now();
        $notification->save();
        $this->assertSame(0, $head->inAppNotifications()->unread()->count());
        $this->expectException(LogicException::class);
        $notification->title = 'Changed';
        $notification->save();
    }

    public function test_notification_unique_per_recipient_event(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $head = $this->user('head@example.test', UserRole::KepalaCabang);
        $document = $this->draft($owner);
        $history = $this->history($document, $this->attachment($document, $owner), $owner);
        $this->notification($owner, $history);
        $this->notification($head, $history);
        $this->expectException(QueryException::class);
        $this->notification($owner, $history);
    }

    public function test_history_is_append_only_and_log_allows_unknown_actor(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $document = $this->draft($owner);
        $history = $this->history($document, $this->attachment($document, $owner), $owner);
        $log = new ActivityLog;
        $log->forceFill(['activity' => ActivityType::LoginFailed, 'description' => 'Unknown actor'])->save();
        $this->assertNull($log->refresh()->actor);
        $this->assertNull($log->document);
        $this->assertSame(ActivityType::LoginFailed, $log->activity);
        $this->expectException(LogicException::class);
        $history->notes = 'Tampered';
        $history->save();
    }

    public function test_document_owner_cannot_be_changed_on_model_instance(): void
    {
        $this->migrate();
        $owner = $this->user('owner@example.test');
        $other = $this->user('other@example.test');
        $document = $this->draft($owner);
        $document->owner()->associate($other);
        $this->expectException(LogicException::class);
        $document->save();
    }
}
