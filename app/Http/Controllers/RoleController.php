<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Role management — view role/permission matrix and update assignments.
 *
 * WHY we don't allow creating/deleting roles via UI:
 * Roles are seeded constants in this system (admin, doctor, nurse,
 * receptionist, cashier). Allowing arbitrary role creation at runtime
 * would require re-auditing the Gate::before logic and could create
 * orphaned roles. The admin manages PERMISSIONS per role, not roles
 * themselves — this is the right boundary for a small clinic system.
 *
 * WHY Cache::forget after permission sync:
 * AppServiceProvider registers gates by loading ALL permissions from the DB.
 * If we add a permission to a role, the gates are already registered for
 * that session. But on the NEXT request, if permissions are cached, the
 * change won't take effect. Clearing the cache ensures the next request
 * re-evaluates the gates with fresh data.
 * (In production, permissions should be cached for performance — this
 * clear() call is the invalidation strategy.)
 */
class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('roles.view', \App\Models\User::class);

        // Load all roles with their permissions, grouped for the matrix view
        $roles = Role::with('permissions')->orderBy('id')->get();

        // Group permissions by their 'group' field for the matrix display
        $permissionGroups = Permission::orderBy('group')->orderBy('name')
                                      ->get()
                                      ->groupBy('group');

        return view('roles.index', compact('roles', 'permissionGroups'));
    }

    /**
     * Sync the permissions for a role.
     *
     * Receives: { permissions: [1, 3, 7, ...] }
     *
     * WHY sync() not attach():
     * sync() atomically replaces the entire permission set. With attach(),
     * removing a permission from the UI would not remove it from the DB —
     * you'd need a separate detach call. sync() is one operation that
     * correctly handles both additions and removals.
     */
    public function syncPermissions(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('roles.manage', \App\Models\User::class);

        // Prevent removing ALL permissions from admin role —
        // admin bypass relies on the role existing, not its permissions,
        // but we still protect it as a safeguard.
        if ($role->name === 'admin') {
            return back()->with('error', 'The Admin role permissions are managed automatically and cannot be modified here.');
        }

        $request->validate([
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($request->permissions ?? []);

        // Clear permission cache so changes take effect on next request
        Cache::forget('roles_with_permissions');

        return back()->with('success', "Permissions for [{$role->label}] updated successfully.");
    }
}