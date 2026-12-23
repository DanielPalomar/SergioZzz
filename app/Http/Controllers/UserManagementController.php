<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DataRetentionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));
        $escapedSearch = addcslashes($search, '%_\\');

        $users = User::query()
            ->with('roles')
            ->withCount('shifts')
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($q) use ($escapedSearch): void {
                    $q->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('email', 'like', "%{$escapedSearch}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['required', 'boolean'],
            'two_factor_email_enabled' => ['nullable', 'boolean'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => (bool) $validated['is_active'],
                'two_factor_email_enabled' => (bool) ($validated['two_factor_email_enabled'] ?? false),
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles(Role::findOrCreate($validated['role'], 'web'));
        });

        return redirect()->route('users.index')->with('status', 'user-created');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', [
            'user' => $user->load('roles'),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['required', 'boolean'],
            'two_factor_email_enabled' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        if ($user->hasRole(UserRole::ADMIN->value)) {
            $otherActiveAdmins = User::role(UserRole::ADMIN->value)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0 && (! (bool) $validated['is_active'] || $validated['role'] !== UserRole::ADMIN->value)) {
                return back()->withInput()->withErrors([
                    'role' => 'No puedes desactivar ni quitar el rol al único administrador activo del sistema.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $user): void {
            $passwordChanged = ! empty($validated['password']);
            $deactivated = ! (bool) $validated['is_active'];

            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->is_active = (bool) $validated['is_active'];
            $user->two_factor_email_enabled = (bool) ($validated['two_factor_email_enabled'] ?? false);

            if ($passwordChanged) {
                $user->password = Hash::make($validated['password']);
            }

            if ($passwordChanged || $deactivated) {
                $user->setRememberToken(Str::random(60));
            }

            $user->save();
            $user->syncRoles(Role::findOrCreate($validated['role'], 'web'));

            if (($passwordChanged || $deactivated) && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        return redirect()->route('users.index')->with('status', 'user-updated');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()->route('users.index')->with('status', 'user-deleted');
    }

    public function anonymize(User $user, DataRetentionService $retentionService): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $retentionService->anonymizeUser($user);

        return redirect()->route('users.index')->with('status', 'user-anonymized');
    }
}
