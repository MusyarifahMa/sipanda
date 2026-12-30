<?php

namespace App\Http\Controllers\Management;

use App\Enums\ActivityType;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Auth\AccountAccess;
use App\Services\Management\BusinessWrite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class UserController
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);
        return view('management.users', ['users' => User::query()->orderBy('name')->orderBy('id')->paginate(15)]);
    }

    public function create()
    {
        Gate::authorize('create', User::class);
        return view('management.user-form', ['target' => null]);
    }

    public function edit(int $id)
    {
        $target = User::query()->findOrFail($id);
        Gate::authorize('update', $target);
        $replacements = [];
        if ($target->is_active && AccountAccess::role($target) === UserRole::KepalaCabang) {
            $replacements = User::query()->where('is_active', true)
                ->whereIn('role', [UserRole::Administrator->value, UserRole::Pengirim->value])
                ->where('id', '!=', auth()->id())->whereDoesntHave('documents')->orderBy('name')->get()
                ->filter(fn (User $user) => AccountAccess::permits($user))
                ->mapWithKeys(fn (User $user) => [$user->id => $user->name.' (#'.$user->id.')'])->all();
        }
        return view('management.user-form', compact('target', 'replacements'));
    }

    private function credentials(Request $request, bool $create): array
    {
        $rules = ['name' => ['required','string','max:255'], 'email' => ['required','string','email:rfc','max:255']];
        if ($create) {
            $rules['role'] = ['required', Rule::enum(UserRole::class)];
            $rules['password'] = ['required','string','confirmed','min:12','max:72',
                static function ($attribute, $value, $fail): void {
                    if (is_string($value) && strlen($value) > 72) { $fail('Kata sandi melebihi batas byte.'); }
                }];
        }
        if (! $create) {
            $rules['password'] = ['nullable','string','min:12','max:72',
                static function ($attribute, $value, $fail): void {
                    if (is_string($value) && strlen($value) > 72) { $fail('Password melebihi batas byte.'); }
                }];
            $rules['password_confirmation'] = ['nullable','string'];
        }
        $data = $request->validate($rules);
        $data['email'] = AccountAccess::normalizeEmail($data['email']);
        if (! AccountAccess::allowsEmail($data['email'])) {
            throw ValidationException::withMessages(['email' => 'Gunakan domain email perusahaan yang telah disetujui.']);
        }
        return $data;
    }

    private function uniqueEmail(string $email, ?int $id = null): void
    {
        $query = User::query()->whereRaw('LOWER(email) = ?', [$email]);
        if ($id !== null) { $query->where('id', '!=', $id); }
        if ($query->exists()) { throw ValidationException::withMessages(['email' => 'Email telah digunakan.']); }
    }

    private function vacantHead(): void
    {
        if (User::query()->activeBranchHeads()->exists()) {
            throw ValidationException::withMessages(['role' => 'Kepala Cabang aktif sudah ditunjuk. Gunakan pergantian Kepala Cabang.']);
        }
    }

    public function store(Request $request)
    {
        Gate::authorize('create', User::class);
        $data = $this->credentials($request, true);
        BusinessWrite::run(function () use ($request, $data): void {
            Gate::authorize('create', User::class);
            $this->uniqueEmail($data['email']);
            $role = UserRole::from($data['role']);
            if ($role === UserRole::KepalaCabang) { $this->vacantHead(); }
            $target = new User;
            $target->forceFill(['name' => $data['name'], 'email' => $data['email'],
                'password' => Hash::make($data['password']), 'role' => $role, 'is_active' => true])->save();
            BusinessWrite::log($request->user(), ActivityType::UserCreated, 'Akun #'.$target->id.' dibuat.');
        });
        return redirect()->route('management.users.index')->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('update', User::query()->findOrFail($id));
        $passwordProvided = $request->filled('password');
        $confirmationProvided = $request->filled('password_confirmation');
        if ($confirmationProvided && ! $passwordProvided) {
            throw ValidationException::withMessages(['password' => 'Konfirmasi password hanya dapat digunakan saat password baru diisi.']);
        }
        if ($passwordProvided && ! $confirmationProvided) {
            throw ValidationException::withMessages(['password_confirmation' => 'Konfirmasi password wajib diisi.']);
        }
        $data = $this->credentials($request, false);
        if ($passwordProvided && ! hash_equals((string) $data['password'], (string) $request->input('password_confirmation'))) {
            throw ValidationException::withMessages(['password_confirmation' => 'Konfirmasi password tidak sesuai.']);
        }
        BusinessWrite::run(function () use ($request, $id, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $target);
            // Prevent changing own login identifier or bypassing role/active actions.
            if ($target->is($request->user()) && $data['email'] !== $target->email) {
                throw ValidationException::withMessages(['email' => 'Perubahan email akun sendiri belum tersedia.']);
            }
            $this->uniqueEmail($data['email'], $id);
            $target->fill(['name' => $data['name'], 'email' => $data['email']]);
            if ($target->isDirty('email')) { $target->forceFill(['email_verified_at' => null]); }
            $passwordChanged = ! empty($data['password']);
            if ($passwordChanged) {
                $target->forceFill(['password' => Hash::make($data['password'])])->save();
            }
            $target->save();
            BusinessWrite::log($request->user(), ActivityType::UserUpdated, 'Informasi akun #'.$id.' diperbarui.');
            if ($passwordChanged) {
                BusinessWrite::log($request->user(), ActivityType::PasswordReset,
                    'Password akun #'.$id.' direset oleh Administrator.');
                if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                }
            }
        });
        $request->session()->forget(['password', 'password_confirmation']);
        $message = $passwordProvided ? 'Informasi pengguna dan password berhasil diperbarui.' : 'Informasi pengguna berhasil diperbarui.';
        return redirect()->route('management.users.index')->with('status', $message);
    }

    public function assignRole(Request $request, int $id)
    {
        Gate::authorize('assignRole', User::query()->findOrFail($id));
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);
        BusinessWrite::run(function () use ($request, $id, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('assignRole', $target);
            $next = UserRole::from($data['role']);
            if ($next === AccountAccess::role($target)) { return; }
            // Historical owner access is unresolved; head transfer uses its own atomic action.
            abort_if($target->documents()->exists() || ($target->is_active && AccountAccess::role($target) === UserRole::KepalaCabang), 409);
            if ($target->is_active && $next === UserRole::KepalaCabang) {
                $this->vacantHead();
                abort_unless(AccountAccess::allowsEmail(AccountAccess::normalizeEmail($target->email)), 409);
            }
            $target->forceFill(['role' => $next])->save();
            BusinessWrite::log($request->user(), ActivityType::UserUpdated, 'Role akun #'.$id.' diperbarui.');
        });
        return redirect()->route('management.users.index')->with('status', 'Role diperbarui.');
    }

    public function transferHead(Request $request, int $id)
    {
        Gate::authorize('deactivate', User::query()->findOrFail($id));
        $data = $request->validate(['replacement_id' => ['required', 'integer', 'min:1']]);
        BusinessWrite::run(function () use ($request, $id, $data): void {
            $heads = User::query()->activeBranchHeads()->lockForUpdate()->get();
            abort_unless($heads->count() === 1 && $heads->first()->id === $id, 409);
            $old = $heads->first();
            Gate::authorize('deactivate', $old);
            $replacement = User::query()->lockForUpdate()->findOrFail($data['replacement_id']);
            Gate::authorize('assignRole', $replacement);
            abort_unless(! $replacement->is($old) && AccountAccess::permits($replacement)
                && in_array(AccountAccess::role($replacement), [UserRole::Administrator, UserRole::Pengirim], true)
                && ! $replacement->documents()->exists(), 409);
            $old->forceFill(['is_active' => false])->saveOrFail();
            $replacement->forceFill(['role' => UserRole::KepalaCabang])->saveOrFail();
            abort_unless(User::query()->activeBranchHeads()->count() === 1, 409);
            BusinessWrite::log($request->user(), ActivityType::UserDeactivated, 'Kepala Cabang #'.$old->id.' dinonaktifkan.');
            BusinessWrite::log($request->user(), ActivityType::UserUpdated, 'Kepala Cabang #'.$replacement->id.' ditunjuk menggantikan #'.$old->id.'.');
        });
        return redirect()->route('management.users.index')->with('status', 'Kepala Cabang aktif berhasil diganti.');
    }

    public function deactivate(Request $request, int $id)
    {
        BusinessWrite::run(function () use ($request, $id): void {
            $target = User::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('deactivate', $target);
            abort_if($target->is_active && AccountAccess::role($target) === UserRole::KepalaCabang, 409);
            if (! $target->is_active) { return; }
            $target->forceFill(['is_active' => false])->save();
            BusinessWrite::log($request->user(), ActivityType::UserDeactivated, 'Akun #'.$id.' dinonaktifkan.');
        });
        return redirect()->route('management.users.index')->with('status', 'Pengguna dinonaktifkan.');
    }
}
