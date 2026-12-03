<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffUserRequest;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffUserController extends Controller
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q'));
        $roleId = $request->integer('role_id') ?: null;

        $users = User::query()
            ->with('role')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%"));
            })
            ->when($roleId, fn ($query) => $query->where('role_id', $roleId))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(),
            'search' => $search,
            'roleId' => $roleId,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StaffUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = Role::findOrFail($data['role_id']);

        $user = DB::transaction(function () use ($data, $role) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role_id' => $role->id,
                'is_active' => $data['is_active'],
                'email_verified_at' => now(),
            ]);

            if ($role->slug === Role::CUSTOMER) {
                [$firstName, $lastName] = array_pad(explode(' ', $user->name, 2), 2, '');
                Customer::create([
                    'user_id' => $user->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email,
                ]);
            }

            return $user;
        });

        $this->auditLogger->log('staff.created', $user, [], $user->only(['name', 'email', 'role_id', 'is_active']));

        return redirect()->route('admin.users.index')->with('success', 'Team member created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user->load('role'),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(StaffUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $this->assertCanChangeAccess($request->user(), $user, (int) $data['role_id'], (bool) $data['is_active']);

        $old = $user->only(['name', 'email', 'role_id', 'is_active']);
        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'is_active' => $data['is_active'],
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        $this->auditLogger->log('staff.updated', $user, $old, $user->only([
            'name', 'email', 'role_id', 'is_active',
        ]));

        return redirect()->route('admin.users.index')->with('success', 'Team member updated.');
    }

    private function assertCanChangeAccess(User $actor, User $target, int $roleId, bool $isActive): void
    {
        $superAdmin = Role::where('slug', Role::SUPER_ADMIN)->first();
        $newRole = Role::findOrFail($roleId);

        if ($actor->is($target) && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate your own account.',
            ]);
        }

        if ($actor->is($target) && $newRole->slug !== Role::SUPER_ADMIN) {
            throw ValidationException::withMessages([
                'role_id' => 'You cannot remove your own Super Administrator role.',
            ]);
        }

        if (! $superAdmin || ! $target->isSuperAdmin()) {
            return;
        }

        $losingSuperAdmin = $newRole->id !== $superAdmin->id || ! $isActive;

        if (! $losingSuperAdmin) {
            return;
        }

        $otherActiveSuperAdmins = User::query()
            ->where('role_id', $superAdmin->id)
            ->where('is_active', true)
            ->whereKeyNot($target->id)
            ->count();

        if ($otherActiveSuperAdmins === 0) {
            throw ValidationException::withMessages([
                'role_id' => 'The store must retain at least one active Super Administrator.',
            ]);
        }
    }
}
