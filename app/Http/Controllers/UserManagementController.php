<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\Api\ApproveUserRequest;
use App\Http\Requests\Api\StoreUserRequest;
use App\Http\Requests\Api\UpdateUserRequest;
use App\Models\User;
use App\Services\Users\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'role' => ['sometimes', 'string', Rule::in($this->managedRoleOptions())],
            'is_approved' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:255'],
        ]);

        $users = $this->users->paginate($request->user(), [
            ...$filters,
            'per_page' => 10,
        ]);

        return Inertia::render('users/index', [
            'users' => [
                'data' => $users->getCollection()
                    ->map(fn (User $user): array => $this->userRow($user))
                    ->values(),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'from' => $users->firstItem(),
                    'last_page' => $users->lastPage(),
                    'to' => $users->lastItem(),
                    'total' => $users->total(),
                ],
                'links' => [
                    'prev' => $users->previousPageUrl(),
                    'next' => $users->nextPageUrl(),
                ],
            ],
            'filters' => [
                'role' => $filters['role'] ?? null,
                'is_approved' => array_key_exists('is_approved', $filters) ? (bool) $filters['is_approved'] : null,
                'search' => $filters['search'] ?? '',
            ],
            'roleOptions' => $this->managedRoleOptions(),
            'canCreateUsers' => $request->user()->can('create', User::class),
            'canManageUsers' => $request->user()->isAdmin(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('users/create', [
            'roleOptions' => $this->managedRoleOptions(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->users->create($request->validated());

        return redirect()->route('users.index');
    }

    public function edit(Request $request, User $user): Response
    {
        $this->authorize('update', $user);
        $this->abortIfAdminUser($user);

        return Inertia::render('users/edit', [
            'managedUser' => $this->userRow($user->load('roles')),
            'roleOptions' => $this->managedRoleOptions(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->abortIfAdminUser($user);

        $this->users->update($request->user(), $user, $request->validated());

        return redirect()->route('users.index');
    }

    public function approve(ApproveUserRequest $request, User $user): RedirectResponse
    {
        $this->abortIfAdminUser($user);

        $this->users->approve($user, $request->enum('role', UserRole::class));

        return redirect()->route('users.index');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        $this->abortIfAdminUser($user);

        abort_if($request->user()->is($user), 422, 'You cannot delete your own account from user management.');

        $this->users->delete($user);

        return redirect()->route('users.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function userRow(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_approved' => $user->is_approved,
            'roles' => $user->getRoleNames()->values(),
            'created_at' => $user->created_at?->toFormattedDateString(),
        ];
    }

    /**
     * @return list<string>
     */
    private function managedRoleOptions(): array
    {
        return array_values(
            array_filter(
                UserRole::values(),
                static fn (string $role): bool => $role !== UserRole::Admin->value,
            ),
        );
    }

    private function abortIfAdminUser(User $user): void
    {
        abort_if($user->isAdmin(), 404);
    }
}
