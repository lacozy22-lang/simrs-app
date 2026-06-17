<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Manages system users (admin, doctor, nurse, receptionist, cashier).
 *
 * WHY authorize() on every method instead of a constructor middleware:
 * Per-method authorization is more granular — viewAny() and view() can have
 * different rules. It also uses the Policy we defined, keeping logic in one
 * place rather than spread between routes, middleware, and controllers.
 *
 * WHY DB::transaction on store/update:
 * Creating a user involves two writes: inserting the user row AND syncing
 * roles via the pivot. If the role sync fails, we don't want a user left
 * with no roles. The transaction rolls back both writes atomically.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::with('roles')
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($q2) use ($request) {
                    $q2->where('name', 'like', "%{$request->search}%")
                       ->orWhere('email', 'like', "%{$request->search}%");
                });
            })
            ->when($request->filled('role'), function ($q) use ($request) {
                $q->whereHas('roles', fn ($r) => $r->where('name', $request->role));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString(); // Preserve filters across pagination links

        $roles = Role::orderBy('label')->get();

        return view('users.index', compact('users', 'roles'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles    = Role::orderBy('label')->get();
        $statuses = UserStatus::cases();

        return view('users.create', compact('roles', 'statuses'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'status'   => $request->status,
            ]);

            // sync() removes old roles and adds new ones atomically.
            // For a new user this is equivalent to attach(), but sync()
            // is idempotent — safe to call even if roles already exist.
            if ($request->filled('roles')) {
                $user->roles()->sync($request->roles);
            }
        });

        return redirect()->route('users.index')
                         ->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load('roles.permissions');

        return view('users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles    = Role::orderBy('label')->get();
        $statuses = UserStatus::cases();

        return view('users.edit', compact('user', 'roles', 'statuses'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        DB::transaction(function () use ($request, $user) {
            $data = [
                'name'   => $request->name,
                'email'  => $request->email,
                'status' => $request->status,
            ];

            // Only update the password if a new one was provided.
            // WHY check filled() not just isset():
            // An empty string would pass isset() but should not update the password.
            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);

            // Prevent the currently logged-in admin from removing their own
            // admin role — that would lock them out of user management.
            if ($user->is(auth()->user())) {
                $adminRole = Role::whereName('admin')->value('id');
                $roles     = collect($request->roles ?? []);

                if (! $roles->contains($adminRole)) {
                    $roles->push($adminRole);
                }

                $user->roles()->sync($roles->toArray());
            } else {
                $user->roles()->sync($request->roles ?? []);
            }
        });

        return redirect()->route('users.index')
                         ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        // Prevent self-deletion — an admin cannot delete their own account.
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')
                         ->with('success', 'User deleted successfully.');
    }
}