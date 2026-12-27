<?php

namespace Tests\Feature\Documents;

use App\Enums\ActivityType;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Authorization\RelatedAccess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use App\Models\ApprovalHistory;
use App\Models\DocumentAttachment;
use App\Models\InAppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Event;
use ZipArchive;

class DocumentWorkflowTest extends TestCase
{
    protected const CONNECTION = 'sipanda_ft01b_memory';
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('documents');
        $this->assertTrue(app()->environment('testing'));
        $this->configureDatabase();
        $db = DB::connection(static::CONNECTION);
        $db->beginTransaction();
        $this->started = true;

        config([
            'sipanda-auth.allowed_email_domains' => ['example.test'],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'session.connection' => static::CONNECTION,
            'session.lifetime' => 120,
            'session.encrypt' => false,
            'session.secure' => false,
        ]);
    }

    protected function configureDatabase(): void
    {
        config([
            'database.default' => static::CONNECTION,
            'database.connections.'.static::CONNECTION => [
                'driver' => 'sqlite', 'database' => ':memory:',
                'prefix' => '', 'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge(static::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $db = DB::connection(static::CONNECTION);
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame(1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame(0, Artisan::call('migrate', [
            '--database' => static::CONNECTION, '--force' => true,
        ]), Artisan::output());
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

    private function asActor(User $actor): void
    {
        $this->actingAs($actor, 'web')->withSession([
            AuthenticationService::LAST_ACTIVITY => now()->getTimestamp(),
            AuthenticationService::AUTHENTICATED_ROLE => $actor->role->value,
        ]);
    }

    private function pdf(string $name = 'document.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }

    private function office(string $ext, bool $external = false): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'sipanda-ft01b-');
        try {
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
            $part = $ext === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
            $mime = $ext === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml';
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/'.$part.'" ContentType="'.$mime.'"/></Types>');
            $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.($external ? '<Relationship TargetMode="External" Target="https://example.test"/>' : '<Relationship Id="rId1" Target="'.$part.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"/>').'</Relationships>');
            $zip->addFromString($part, '<root/>');
            $zip->close();
            return UploadedFile::fake()->createWithContent('document.'.$ext, file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }

    private function upload(Document $draft, UploadedFile $file): DocumentAttachment
    {
        $this->post('/management/drafts/'.$draft->id.'/upload', ['file' => $file])
            ->assertRedirect(route('management.drafts.edit', $draft->id));
        return $draft->latestUploadedAttachment()->firstOrFail();
    }

    public function test_private_upload_versions_and_direct_url_scope(): void
    {
        $sender = User::factory()->pengirim()->create();
        $other = User::factory()->pengirim()->create();
        $admin = User::factory()->administrator()->create();
        $draft = Document::factory()->for($sender, 'owner')->create();
        $this->asActor($sender);
        $first = $this->upload($draft, $this->pdf());
        $second = $this->upload($draft, $this->pdf('second.pdf'));
        $this->assertSame(1, $first->version);
        $this->assertSame(2, $second->version);
        Storage::disk('documents')->assertExists([$first->file_path, $second->file_path]);
        $this->get(route('documents.preview', $first->id))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('documents.download', $first->id))->assertForbidden();
        $this->get(route('management.drafts.edit', $draft->id))->assertOk()->assertSee('second.pdf');
        $this->postJson(route('management.drafts.upload', $draft->id), ['file' => UploadedFile::fake()->createWithContent('invalid.pdf', 'not pdf')])->assertUnprocessable();
        $this->assertSame(2, $draft->attachments()->count());
        $this->asActor($other);
        $this->get(route('documents.preview', $first->id))->assertNotFound();
        $this->postJson(route('management.drafts.upload', $draft->id), ['file' => $this->pdf()])->assertNotFound();
        $this->asActor($admin);
        $this->get(route('documents.preview', $first->id))->assertNotFound();
        $this->get(route('documents.show', $draft->id))->assertNotFound();
        $this->postJson(route('management.drafts.upload', $draft->id), ['file' => $this->pdf()])->assertForbidden();
    }

    public function test_office_types_and_external_relationship_guard(): void
    {
        $sender = User::factory()->pengirim()->create();
        $draft = Document::factory()->for($sender, 'owner')->create();
        $this->asActor($sender);
        foreach (['docx', 'xlsx'] as $ext) {
            $file = $this->upload($draft, $this->office($ext));
            $this->get(route('documents.preview', $file->id))->assertStatus(415);
        }
        $this->postJson(route('management.drafts.upload', $draft->id), ['file' => $this->office('docx', true)])->assertUnprocessable();
        $this->postJson(route('management.drafts.upload', $draft->id), ['file' => UploadedFile::fake()->createWithContent('wrong.xlsx', 'not zip')])->assertUnprocessable();
        $this->assertSame(2, $draft->attachments()->count());
    }

    public function test_submit_snapshots_latest_version_and_notifies_eligible_reviewers(): void
    {
        $sender = User::factory()->pengirim()->create();
        $admins = User::factory()->administrator()->count(2)->create();
        User::factory()->administrator()->inactive()->create();
        $head = User::factory()->createActiveBranchHead();
        $draft = Document::factory()->for($sender, 'owner')->create();
        $this->asActor($sender);
        $this->postJson(route('management.drafts.submit', $draft->id), ['expected_version' => 1])->assertUnprocessable();
        $draft->fill(['title' => '<script>test</script>', 'category_id' => DocumentCategory::factory()->create()->id, 'document_date' => now()->toDateString()])->save();
        $first = $this->upload($draft, $this->pdf());
        $latest = $this->upload($draft, $this->pdf('latest.pdf'));
        $this->postJson(route('management.drafts.submit', $draft->id), ['expected_version' => 1])->assertConflict();
        $this->post(route('management.drafts.submit', $draft->id), ['expected_version' => 2])->assertRedirect(route('documents.show', $draft->id));
        $this->assertSame(DocumentStatus::PendingApproval, $draft->fresh()->status);
        $history = $draft->latestSubmittedHistory()->firstOrFail();
        $this->assertSame($latest->id, $history->attachment_id);
        $this->assertSame('<script>test</script>', $history->metadata_snapshot['title']);
        $this->assertEqualsCanonicalizing([...$admins->modelKeys(), $head->id], $history->notifications()->pluck('user_id')->all());
        $this->assertDatabaseHas('activity_logs', ['document_id' => $draft->id, 'activity' => ActivityType::DocumentSubmitted->value]);
        $this->postJson(route('management.drafts.submit', $draft->id), ['expected_version' => 2])->assertConflict();
        $this->asActor($admins->first());
        $this->get(route('documents.index'))->assertOk()->assertSee('test')->assertDontSee('<script>test</script>', false);
        $this->get(route('documents.show', $draft->id))->assertOk()->assertSee('latest.pdf');
        $this->get(route('documents.preview', $latest->id))->assertOk();
        $this->get(route('documents.download', $latest->id))->assertOk();
        $this->get(route('documents.download', $first->id))->assertNotFound();
        $this->assertSame(1, $draft->approvalHistories()->count());
    }

    public function test_submission_rolls_back_when_notification_fails(): void
    {
        $sender = User::factory()->pengirim()->create();
        User::factory()->administrator()->create();
        User::factory()->createActiveBranchHead();
        $draft = Document::factory()->complete()->for($sender, 'owner')->create();
        $this->asActor($sender);
        $file = $this->upload($draft, $this->pdf());
        $event = 'eloquent.creating: '.InAppNotification::class;
        Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic notification failure'); });
        try {
            $this->postJson(route('management.drafts.submit', $draft->id), ['expected_version' => 1])->assertStatus(500);
        } finally {
            Event::forget($event);
        }
        $this->assertSame(DocumentStatus::Draft, $draft->fresh()->status);
        $this->assertSame(0, ApprovalHistory::query()->count());
        $this->assertSame(0, InAppNotification::query()->count());
        $this->assertDatabaseMissing('activity_logs', ['document_id' => $draft->id, 'activity' => ActivityType::DocumentSubmitted->value]);
        Storage::disk('documents')->assertExists($file->file_path);
    }

    public function test_atomic_head_transfer_and_stale_request_guard(): void
    {
        $admin = User::factory()->administrator()->create();
        $old = User::factory()->createActiveBranchHead();
        $candidate = User::factory()->pengirim()->create();
        $owner = User::factory()->pengirim()->create();
        Document::factory()->for($owner, 'owner')->create();
        $this->asActor($admin);
        $this->get(route('management.users.edit', $old->id))->assertOk()->assertSee('Pergantian Kepala Cabang');
        $url = route('management.users.transfer-head', $old->id);
        $this->postJson($url, ['replacement_id' => $admin->id])->assertForbidden();
        $this->postJson($url, ['replacement_id' => $owner->id])->assertConflict();
        $this->post($url, ['replacement_id' => $candidate->id])->assertRedirect(route('management.users.index'));
        $this->assertFalse($old->fresh()->is_active);
        $this->assertSame(UserRole::KepalaCabang, $old->fresh()->role);
        $this->assertSame(UserRole::KepalaCabang, $candidate->fresh()->role);
        $this->assertTrue($candidate->fresh()->is_active);
        $this->assertSame(1, User::query()->activeBranchHeads()->count());
        $this->postJson($url, ['replacement_id' => $owner->id])->assertConflict();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'activity' => ActivityType::UserDeactivated->value]);
    }
    public function test_head_transfer_rolls_back_on_audit_failure(): void
    {
        $admin = User::factory()->administrator()->create();
        $head = User::factory()->createActiveBranchHead();
        $replacement = User::factory()->pengirim()->create();
        $this->asActor($admin);
        $event = 'eloquent.creating: '.ActivityLog::class;
        Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic audit failure'); });
        try {
            $this->postJson(route('management.users.transfer-head', $head->id), ['replacement_id' => $replacement->id])->assertStatus(500);
        } finally {
            Event::forget($event);
        }
        $this->assertTrue($head->fresh()->is_active);
        $this->assertSame(UserRole::KepalaCabang, $head->fresh()->role);
        $this->assertSame(UserRole::Pengirim, $replacement->fresh()->role);
        $this->assertSame(1, User::query()->activeBranchHeads()->count());
    }

    public function test_upload_failure_removes_unreferenced_file_and_size_is_bounded(): void
    {
        $sender = User::factory()->pengirim()->create();
        $draft = Document::factory()->for($sender, 'owner')->create();
        $this->asActor($sender);
        $this->postJson(route('management.drafts.upload', $draft->id), [
            'file' => UploadedFile::fake()->createWithContent('large.pdf', '%PDF-'.str_repeat('x', 20000000)),
        ])->assertUnprocessable();
        $event = 'eloquent.creating: '.ActivityLog::class;
        Event::listen($event, static function (): never { throw new \RuntimeException('Synthetic audit failure'); });
        try {
            $this->postJson(route('management.drafts.upload', $draft->id), ['file' => $this->pdf()])->assertStatus(500);
        } finally {
            Event::forget($event);
        }
        $this->assertSame(0, $draft->attachments()->count());
        $this->assertSame([], Storage::disk('documents')->allFiles());
    }
}
