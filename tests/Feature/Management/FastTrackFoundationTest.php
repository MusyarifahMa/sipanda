<?php

namespace Tests\Feature\Management;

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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FastTrackFoundationTest extends TestCase
{
    protected const CONNECTION = 'sipanda_ft01_memory';
    private bool $started = false;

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

    private function asActor(User $actor): void
    {
        $this->actingAs($actor, 'web')->withSession([
            AuthenticationService::LAST_ACTIVITY => now()->getTimestamp(),
            AuthenticationService::AUTHENTICATED_ROLE => $actor->role->value,
        ]);
    }

    public function test_routes_are_protected_and_role_specific(): void
    {
        $this->get('/management/users')->assertRedirect(route('login'));
        $sender = User::factory()->pengirim()->create();
        $this->asActor($sender);
        $this->get('/management/users')->assertForbidden();
        $this->post('/management/categories', ['name' => 'Denied'])->assertForbidden();
        $this->get('/management/drafts')->assertOk();
        $head = User::factory()->createActiveBranchHead();
        $this->asActor($head);
        $this->get('/management/users')->assertForbidden();
        $this->get('/management/drafts')->assertForbidden();
        $admin = User::factory()->administrator()->create();
        $this->asActor($admin);
        $this->get('/management/users/create')->assertOk()->assertSee('Email perusahaan');
        $this->get('/management/categories/create')->assertOk();
        $this->get('/management/drafts')->assertForbidden();
    }

    public function test_user_create_hashes_password_and_protects_domain_role_and_head_invariants(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->asActor($admin);
        $password = 'Synthetic-FT01-only-2026';
        $data = ['name' => 'Synthetic staff', 'email' => 'NEW@example.test', 'role' => 'pengirim', 'password' => $password, 'password_confirmation' => $password];
        $this->post('/management/users', $data)->assertRedirect(route('management.users.index'));
        $user = User::query()->where('email', 'new@example.test')->sole();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNotSame($password, $user->password);
        $this->assertSame(UserRole::Pengirim, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'activity' => ActivityType::UserCreated->value]);
        $this->postJson('/management/users', array_replace($data, ['email' => 'u@other.test']))->assertUnprocessable();
        $this->postJson('/management/users', array_replace($data, ['email' => 'wrongrole@example.test', 'role' => 'owner']))->assertUnprocessable();
        $this->postJson('/management/users', $data)->assertUnprocessable();
        User::factory()->createActiveBranchHead();
        $this->postJson('/management/users', array_replace($data, ['email' => 'head2@example.test', 'role' => 'kepala_cabang']))->assertUnprocessable();
        $this->assertSame(1, User::query()->activeBranchHeads()->count());
    }

    public function test_user_mutation_whitelist_separate_role_deactivation_and_history_guard(): void
    {
        $admin = User::factory()->administrator()->create();
        $sender = User::factory()->pengirim()->create();
        $head = User::factory()->createActiveBranchHead();
        $this->asActor($admin);
        $this->get('/management/users/'.$sender->id.'/edit')->assertOk();
        $this->patch('/management/users/'.$sender->id, ['name' => 'Updated', 'email' => $sender->email, 'role' => 'administrator', 'is_active' => false, 'password' => 'Injected'])->assertSessionHasErrors(['password_confirmation']);
        $sender->refresh();
        $this->assertNotSame('Updated', $sender->name);
        $this->assertSame(UserRole::Pengirim, $sender->role);
        $this->assertTrue($sender->is_active);
        $this->post('/management/users/'.$admin->id.'/role', ['role' => 'pengirim'])->assertForbidden();
        $this->post('/management/users/'.$admin->id.'/deactivate')->assertForbidden();
        $this->post('/management/users/'.$head->id.'/deactivate')->assertConflict();
        $this->post('/management/users/'.$head->id.'/role', ['role' => 'pengirim'])->assertConflict();
        Document::factory()->for($sender, 'owner')->draft()->create();
        $this->post('/management/users/'.$sender->id.'/role', ['role' => 'administrator'])->assertConflict();
        $this->post('/management/users/'.$sender->id.'/deactivate')->assertRedirect();
        $this->assertFalse($sender->fresh()->is_active);
        $this->assertSame(1, $sender->documents()->count());
        $other = User::factory()->pengirim()->create();
        $this->post('/management/users/'.$other->id.'/role', ['role' => 'administrator'])->assertRedirect();
        $this->assertSame(UserRole::Administrator, $other->fresh()->role);
    }

    public function test_administrator_can_edit_information_and_reset_password_atomically(): void
    {
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->pengirim()->create(['password' => 'Old-Synthetic-Password']);
        $this->asActor($admin);

        $this->get('/management/users/'.$target->id.'/edit')
            ->assertOk()->assertSee('Edit Pengguna')->assertSee('Ubah Password')
            ->assertSee('name="password"', false)->assertSee('name="password_confirmation"', false);

        $newPassword = 'New-Synthetic-Password-2026';
        $this->patch('/management/users/'.$target->id, [
            'name' => 'Updated target',
            'email' => $target->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ])->assertRedirect(route('management.users.index'))
            ->assertSessionHas('status', 'Informasi pengguna dan password berhasil diperbarui.');

        $target->refresh();
        $this->assertSame('Updated target', $target->name);
        $this->assertTrue(Hash::check($newPassword, $target->password));
        $this->assertFalse(Hash::check('Old-Synthetic-Password', $target->password));
        $this->assertTrue(Auth::guard('web')->attempt(['email' => $target->email, 'password' => $newPassword]));
        Auth::guard('web')->logout();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'activity' => ActivityType::PasswordReset->value,
        ]);
    }

    public function test_password_update_validation_keeps_old_password_and_is_atomic(): void
    {
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->pengirim()->create(['password' => 'Old-Synthetic-Password']);
        $oldHash = $target->password;
        $oldName = $target->name;
        $this->asActor($admin);

        $this->patch('/management/users/'.$target->id, [
            'name' => 'Should roll back',
            'email' => $target->email,
            'password' => 'Short',
            'password_confirmation' => 'Short',
        ])->assertSessionHasErrors('password');
        $target->refresh();
        $this->assertSame($oldName, $target->name);
        $this->assertSame($oldHash, $target->password);

        $this->patch('/management/users/'.$target->id, [
            'name' => 'Too long',
            'email' => $target->email,
            'password' => str_repeat('a', 73),
            'password_confirmation' => str_repeat('a', 73),
        ])->assertSessionHasErrors('password');
        $target->refresh();
        $this->assertSame($oldName, $target->name);
        $this->assertSame($oldHash, $target->password);

        $this->patch('/management/users/'.$target->id, [
            'name' => 'Should not persist',
            'email' => $target->email,
            'password_confirmation' => 'Confirmation-Only-Password',
        ])->assertSessionHasErrors('password');
        $target->refresh();
        $this->assertSame($oldName, $target->name);
        $this->assertSame($oldHash, $target->password);

        $this->patch('/management/users/'.$target->id, [
            'name' => 'Should not persist',
            'email' => $target->email,
            'password' => 'Valid-Synthetic-Password',
            'password_confirmation' => 'Different-Synthetic-Password',
        ])->assertSessionHasErrors('password_confirmation');
        $target->refresh();
        $this->assertSame($oldName, $target->name);
        $this->assertSame($oldHash, $target->password);

        $this->patch('/management/users/'.$target->id, [
            'name' => 'No password change',
            'email' => $target->email,
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect();
        $target->refresh();
        $this->assertSame('No password change', $target->name);
        $this->assertSame($oldHash, $target->password);
    }

    public function test_password_reset_revokes_target_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $admin = User::factory()->administrator()->create();
        $target = User::factory()->pengirim()->create();
        DB::table('sessions')->insert([
            'id' => 'target-old-session',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'synthetic',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
        $this->asActor($admin);

        $this->patch('/management/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'password' => 'Replacement-Synthetic-Password',
            'password_confirmation' => 'Replacement-Synthetic-Password',
        ])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'target-old-session', 'user_id' => $target->id]);
    }

    public function test_category_duplicate_names_allowed_and_deactivation_retains_reference(): void
    {
        $admin = User::factory()->administrator()->create();
        $sender = User::factory()->pengirim()->create();
        $this->asActor($admin);
        $this->post('/management/categories', ['name' => 'Kategori sama', 'is_active' => false])->assertRedirect();
        $this->post('/management/categories', ['name' => 'Kategori sama'])->assertRedirect();
        $this->assertSame(2, DocumentCategory::where('name', 'Kategori sama')->count());
        $category = DocumentCategory::where('name', 'Kategori sama')->firstOrFail();
        $this->assertTrue($category->is_active);
        $draft = Document::factory()->for($sender, 'owner')->draft()->create(['category_id' => $category->id]);
        $this->get('/management/categories/'.$category->id.'/edit')->assertOk();
        $this->patch('/management/categories/'.$category->id, ['name' => 'Updated'])->assertRedirect();
        $this->post('/management/categories/'.$category->id.'/deactivate')->assertRedirect();
        $this->assertFalse($category->fresh()->is_active);
        $this->assertSame($category->id, $draft->fresh()->category_id);
        $this->asActor($sender);
        $this->postJson('/management/drafts', ['category_id' => $category->id])->assertUnprocessable();
    }

    public function test_partial_draft_is_private_and_owner_status_are_not_client_fields(): void
    {
        $sender = User::factory()->pengirim()->create();
        $other = User::factory()->pengirim()->create();
        $admin = User::factory()->administrator()->create();
        $this->asActor($sender);
        $this->get('/management/drafts/create')->assertOk();
        $this->post('/management/drafts', ['user_id' => $other->id, 'status' => 'approved'])->assertRedirect();
        $draft = Document::query()->sole();
        $this->assertSame($sender->id, $draft->user_id);
        $this->assertSame(DocumentStatus::Draft, $draft->status);
        $this->assertNull($draft->title);
        $this->assertNull($draft->submitted_at);
        $this->patch('/management/drafts/'.$draft->id, ['title' => '<script>private marker</script>'])->assertRedirect();
        $this->get('/management/drafts')->assertOk()->assertSee('<script>private marker</script>')->assertDontSee('<script>private marker</script>', false);
        $this->asActor($other);
        $this->get('/management/drafts')->assertOk()->assertDontSee('private marker');
        $this->get('/management/drafts/'.$draft->id.'/edit')->assertNotFound();
        $this->patch('/management/drafts/'.$draft->id, ['title' => 'stolen'])->assertNotFound();
        $this->asActor($admin);
        $this->get('/management/drafts/'.$draft->id.'/edit')->assertForbidden();
        $this->assertFalse(RelatedAccess::logs($admin)->where('document_id', $draft->id)->exists());
        $this->assertSame('<script>private marker</script>', $draft->fresh()->title);
    }
}
