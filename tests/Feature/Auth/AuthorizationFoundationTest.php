<?php

namespace Tests\Feature\Auth;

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
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use Database\Factories\ActivityLogFactory;
use Database\Factories\ApprovalHistoryFactory;
use Database\Factories\DocumentAttachmentFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthorizationFoundationTest extends TestCase
{
    protected const CONNECTION = 'sipanda_auth02_memory';
    private bool $started = false;
    private const PASSWORD = 'Synthetic-Auth02-Test-Only!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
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

    private function actors(): array
    {
        return [
            User::factory()->administrator()->create(['password' => self::PASSWORD]),
            User::factory()->createActiveBranchHead(['password' => self::PASSWORD]),
            User::factory()->pengirim()->create(['password' => self::PASSWORD]),
            User::factory()->pengirim()->create(),
        ];
    }

    private function allowed(User $actor, string $ability, mixed $resource): bool
    {
        return Gate::forUser($actor)->allows($ability, $resource);
    }

    public function test_role_dashboard_routes_reject_every_cross_role_request(): void
    {
        [$admin, $head, $sender] = $this->actors();
        foreach ([$admin, $head, $sender] as $actor) {
            Auth::forgetGuards();
            $login = $this->post('/login', [
                'email' => $actor->email, 'password' => self::PASSWORD, 'role' => 'administrator',
            ])->assertRedirect(route('dashboard'));
            $cookie = $login->getCookie(config('session.cookie'));
            $this->assertNotNull($cookie);
            $this->withCookie(config('session.cookie'), $cookie->getValue());
            Auth::forgetGuards();
            $landing = $this->get('/dashboard?role=administrator');
            $landing->assertRedirect(route('dashboard.'.$actor->role->value));
            foreach (UserRole::cases() as $role) {
                $response = $this->get(route('dashboard.'.$role->value));
                if ($role === $actor->role) {
                    $response->assertOk()->assertSee($role->label());
                } else {
                    $response->assertForbidden();
                }
            }
            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest('web');
            Auth::forgetGuards();
            $this->withCookie(config('session.cookie'), str_repeat('x', 40));
        }
    }

    public function test_guests_cannot_access_any_role_dashboard(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->get(route('dashboard.'.$role->value))->assertRedirect(route('login'));
        }
        $this->getJson(route('dashboard.administrator'))->assertUnauthorized();
    }

    public function test_document_lists_and_object_policies_agree_for_every_role_and_status(): void
    {
        [$admin, $head, $sender, $other] = $this->actors();
        $docs = [
            Document::factory()->for($sender, 'owner')->draft()->create(),
            Document::factory()->for($sender, 'owner')->pendingApproval($head)->create(),
            Document::factory()->for($sender, 'owner')->approved($head)->create(),
            Document::factory()->for($sender, 'owner')->rejected($head)->create(),
            Document::factory()->for($sender, 'owner')->revisionRequired($head)->create(),
            Document::factory()->for($other, 'owner')->draft()->create(),
            Document::factory()->for($other, 'owner')->pendingApproval($head)->create(),
        ];
        foreach ([$admin, $head, $sender, $other] as $actor) {
            $ids = DocumentAccess::visibleTo($actor)->pluck('id')->all();
            foreach ($docs as $doc) {
                $owner = $actor->is($doc->owner);
                $reviewer = $actor->role !== UserRole::Pengirim;
                $expected = $reviewer ? $doc->status !== DocumentStatus::Draft : $owner;
                $this->assertSame($expected, in_array($doc->id, $ids, true));
                $this->assertSame($expected, $this->allowed($actor, 'view', $doc));
                $edit = ! $reviewer && $owner && in_array($doc->status, [DocumentStatus::Draft, DocumentStatus::RevisionRequired], true);
                foreach (['update', 'upload'] as $ability) {
                    $this->assertSame($edit, $this->allowed($actor, $ability, $doc));
                }
                $this->assertSame(! $reviewer && $owner && $doc->status === DocumentStatus::Draft, $this->allowed($actor, 'submit', $doc));
                $this->assertSame(! $reviewer && $owner && $doc->status === DocumentStatus::RevisionRequired, $this->allowed($actor, 'resubmit', $doc));
                foreach (['review', 'approve', 'reject', 'requestRevision'] as $ability) {
                    $this->assertSame($reviewer && $doc->status === DocumentStatus::PendingApproval, $this->allowed($actor, $ability, $doc));
                }
                $this->assertFalse($this->allowed($actor, 'delete', $doc));
            }
            $this->assertSame($actor->role === UserRole::Pengirim, $this->allowed($actor, 'create', Document::class));
        }
        // Transient status is never available to list/decision policies.
        DB::table('documents')->where('id', $docs[1]->id)->update(['status' => DocumentStatus::Resubmitted->value]);
        foreach ([$admin, $head, $sender] as $actor) {
            $this->assertFalse($this->allowed($actor, 'view', $docs[1]));
        }
    }

    public function test_after_first_decision_policy_denies_stale_second_decision(): void
    {
        [$admin, $head, $sender] = $this->actors();
        $doc = Document::factory()->for($sender, 'owner')->pendingApproval($head)->create();
        $this->assertTrue($this->allowed($admin, 'approve', $doc));
        $this->assertTrue($this->allowed($head, 'reject', $doc));
        // Simulate committed state in isolated storage; NOT a concurrency/workflow test.
        DB::table('documents')->where('id', $doc->id)->update(['status' => DocumentStatus::Approved->value]);
        foreach ([$admin, $head] as $actor) {
            foreach (['approve', 'reject', 'requestRevision'] as $ability) {
                $this->assertFalse($this->allowed($actor, $ability, $doc));
            }
        }
    }

    public function test_private_attachment_versions_histories_notifications_and_logs(): void
    {
        [$admin, $head, $sender, $other] = $this->actors();
        $draft = Document::factory()->for($sender, 'owner')->create();
        $draftFile = DocumentAttachmentFactory::new()->forVersion($draft, 1)->create();
        $draftLog = ActivityLogFactory::new()->forActor($sender, ActivityType::DocumentCreated, $draft)->create();
        $doc = Document::factory()->for($sender, 'owner')->revisionRequired($head)->create();
        $submitted = $doc->latestSubmittedHistory()->firstOrFail()->attachment;
        $new = DocumentAttachmentFactory::new()->forVersion($doc, 2)->create();
        $history = $doc->latestSubmittedHistory()->firstOrFail();
        $notification = $history->notifications()->firstOrFail();
        foreach ([$admin, $head, $other] as $actor) {
            $this->assertFalse($this->allowed($actor, 'view', $draftFile));
            $this->assertFalse($this->allowed($actor, 'preview', $new));
            $this->assertFalse($this->allowed($actor, 'view', $draftLog));
            $this->assertFalse(RelatedAccess::attachments($actor)->whereKey($draftFile->id)->exists());
        }
        foreach ([$admin, $head] as $actor) {
            $this->assertTrue($this->allowed($actor, 'preview', $submitted));
            $this->assertTrue($this->allowed($actor, 'download', $submitted));
            $this->assertTrue($this->allowed($actor, 'view', $history));
            $this->assertFalse($this->allowed($actor, 'update', $history));
        }
        $this->assertTrue($this->allowed($sender, 'preview', $draftFile));
        $this->assertTrue($this->allowed($sender, 'preview', $new));
        $this->assertFalse($this->allowed($sender, 'download', $submitted));
        $this->assertFalse($this->allowed($other, 'view', $history));
        $this->assertTrue($this->allowed($head, 'markRead', $notification));
        foreach ([$admin, $sender, $other] as $actor) {
            $this->assertFalse($this->allowed($actor, 'view', $notification));
            $this->assertFalse($this->allowed($actor, 'markRead', $notification));
        }
        $this->assertFalse(RelatedAccess::logs($admin)->whereKey($draftLog->id)->exists());
        $this->assertTrue($this->allowed($admin, 'viewAny', ActivityLog::class));
        $this->assertFalse($this->allowed($head, 'viewAny', ActivityLog::class));
    }

    public function test_management_is_admin_only_and_no_self_role_change_or_hard_delete(): void
    {
        [$admin, $head, $sender] = $this->actors();
        $category = DocumentCategory::factory()->create();
        foreach ([$admin, $head, $sender] as $actor) {
            $manager = $actor->is($admin);
            foreach ([User::class, DocumentCategory::class] as $model) {
                $this->assertSame($manager, $this->allowed($actor, 'viewAny', $model));
                $this->assertSame($manager, $this->allowed($actor, 'create', $model));
            }
            $this->assertSame($manager, $this->allowed($actor, 'assignRole', $sender));
            $this->assertSame($manager, $this->allowed($actor, 'deactivate', $category));
            $this->assertFalse($this->allowed($actor, 'delete', $sender));
            $this->assertFalse($this->allowed($actor, 'unknownAbility', $category));
        }
        $this->assertFalse($this->allowed($admin, 'assignRole', $admin));
        $this->assertFalse($this->allowed($admin, 'deactivate', $admin));
        $this->assertTrue($this->allowed($sender, 'selectForSubmission', $category));
        DB::table('document_categories')->where('id', $category->id)->update(['is_active' => false]);
        $this->assertFalse($this->allowed($sender, 'selectForSubmission', $category));
    }

    public function test_stale_actor_and_inactive_or_invalid_account_fail_closed(): void
    {
        [$admin, $head, $sender] = $this->actors();
        $doc = Document::factory()->for($sender, 'owner')->pendingApproval($head)->create();
        $this->assertTrue($this->allowed($admin, 'approve', $doc));
        DB::table('users')->where('id', $admin->id)->update(['is_active' => false]);
        $this->assertFalse($this->allowed($admin, 'approve', $doc));
        $this->assertSame(0, DocumentAccess::visibleTo($admin)->count());
        DB::table('users')->where('id', $sender->id)->update(['role' => UserRole::Administrator->value]);
        $this->assertFalse($this->allowed($sender, 'view', $doc));
        $this->assertFalse($this->allowed($sender, 'viewAny', User::class));
        User::factory()->kepalaCabang()->create(['is_active' => true]);
        $this->assertFalse($this->allowed($head, 'approve', $doc));
        $unprovisioned = User::factory()->create();
        $this->assertFalse($this->allowed($unprovisioned, 'view', $doc));
        DB::table('users')->where('id', $unprovisioned->id)->update(['role' => 'invalid_role', 'is_active' => true]);
        $this->assertFalse($this->allowed($unprovisioned->fresh(), 'view', $doc));
    }

    public function test_admin_fixture_can_record_all_decision_actor_snapshots(): void
    {
        [$admin, $head, $sender] = $this->actors();
        foreach ([ApprovalAction::Approve, ApprovalAction::Reject, ApprovalAction::RequestRevision] as $action) {
            $doc = Document::factory()->for($sender, 'owner')->pendingApproval($head)->create();
            $file = $doc->latestSubmittedHistory()->firstOrFail()->attachment;
            $event = ApprovalHistoryFactory::new()->forEvent($file, $admin, $action, 'Synthetic note')->create();
            $this->assertSame($admin->id, $event->fresh()->user_id);
            $this->assertSame(UserRole::Administrator, $event->fresh()->actor_role_snapshot);
        }
        $this->expectException(\LogicException::class);
        ApprovalHistoryFactory::new()->forEvent($file, $sender, ApprovalAction::Approve);
    }
}
