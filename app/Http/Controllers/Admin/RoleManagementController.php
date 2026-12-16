<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    /**
     * Display a listing of users, their roles, and associated permissions.
     */
    public function index(Request $request): View
    {
        $query = $this->buildFilteredUsersQuery($request);
        $paginated = $query->latest()->paginate(10);
        $users = $paginated->withQueryString();
        $roles = Role::with('permissions')->get();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'totalUsers' => User::count(),
            'adminCount' => $this->countByRoleSlugs(['admin']),
            'managerCount' => $this->countByRoleSlugs(['counsellor', 'manager']),
            'standardUserCount' => $this->countByRoleSlugs(['student', 'user']),
        ]);
    }

    /**
     * Update the role for a specific user.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $newRole = Role::findOrFail($validated['role_id']);

        if ($error = $this->validateRoleChangeSafeguards($user, $newRole)) {
            return back()->with('error', $error);
        }

        $previousRoleName = $user->role ? $user->role->name : 'None';
        $user->update(['role_id' => $newRole->id]);

        return back()->with('success', "Updated role for {$user->name} from {$previousRoleName} to {$newRole->name}. Permissions have been updated.");
    }

    private function buildFilteredUsersQuery(Request $request)
    {
        $query = User::with('role.permissions');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->whereHas('role', fn ($builder) => $builder->where('slug', $request->input('role')));
        }

        return $query;
    }

    private function countByRoleSlugs(array $slugs): int
    {
        return User::whereHas('role', fn ($builder) => $builder->whereIn('slug', $slugs))->count();
    }

    private function validateRoleChangeSafeguards(User $user, Role $newRole): ?string
    {
        if ($user->id === auth()->id() && $user->role_id != $newRole->id) {
            return 'Security protection: You cannot alter your own Administrator role to prevent lockout.';
        }

        if ($user->isAdmin() && $newRole->slug !== 'admin' && $this->countByRoleSlugs(['admin']) <= 1) {
            return 'Action denied: The system must always have at least one active Administrator.';
        }

        return null;
    }
}

