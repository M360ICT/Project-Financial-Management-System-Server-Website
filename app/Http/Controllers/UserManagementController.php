<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditTrailService $auditTrail,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            })
            ->when($role !== '' && in_array($role, UserRole::values(), true), function ($query) use ($role): void {
                $query->where('role', $role);
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role instanceof UserRole ? $u->role->value : (string) $u->role,
                'role_label' => $u->role instanceof UserRole ? $u->role->label() : ucfirst((string) $u->role),
                'designation' => $u->designation,
                'is_active' => (bool) $u->is_active,
                'created_at' => $u->created_at?->toDateString(),
                'is_self' => (int) $u->id === (int) $request->user()->id,
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
            'roles' => array_map(fn (UserRole $r): array => [
                'value' => $r->value,
                'label' => $r->label(),
            ], UserRole::cases()),
            'summary' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'accountants' => User::query()->where('role', UserRole::Accountant->value)->count(),
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create([
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'password' => Hash::make((string) $validated['password']),
            'role' => $validated['role'],
            'designation' => isset($validated['designation']) && trim((string) $validated['designation']) !== ''
                ? trim((string) $validated['designation'])
                : null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'user.created',
            auditable: $user,
            projectId: null,
            oldValues: null,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => (bool) $user->is_active,
            ],
            request: $request,
        );

        return back()->with('success', "User {$user->name} ({$user->role->label()}) created.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $isActive = (bool) ($validated['is_active'] ?? $user->is_active);

        if ((int) $user->id === (int) $request->user()->id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => 'You cannot deactivate your own active administrator account.',
            ]);
        }

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role instanceof UserRole ? $user->role->value : (string) $user->role,
            'is_active' => (bool) $user->is_active,
        ];

        $payload = [
            'name' => trim((string) $validated['name']),
            'email' => strtolower(trim((string) $validated['email'])),
            'role' => $validated['role'],
            'designation' => isset($validated['designation']) && trim((string) $validated['designation']) !== ''
                ? trim((string) $validated['designation'])
                : null,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $user->update($payload);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'user.updated',
            auditable: $user,
            projectId: null,
            oldValues: $oldValues,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => (bool) $user->is_active,
            ],
            request: $request,
        );

        return back()->with('success', "User {$user->name} updated.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => 'You cannot deactivate your own active administrator account.',
            ]);
        }

        $oldActive = (bool) $user->is_active;
        $user->update(['is_active' => ! $oldActive]);

        $this->auditTrail->record(
            actor: $request->user(),
            action: 'user.status_toggled',
            auditable: $user,
            projectId: null,
            oldValues: ['is_active' => $oldActive],
            newValues: ['is_active' => (bool) $user->is_active],
            request: $request,
        );

        return back()->with('success', sprintf(
            'User %s has been %s.',
            $user->name,
            $user->is_active ? 'activated' : 'deactivated'
        ));
    }
}
