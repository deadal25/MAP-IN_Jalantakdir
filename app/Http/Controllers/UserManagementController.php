<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GoogleSheetsSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    private function ensureAccountManager(): void
    {
        if (!Auth::check() || (!Auth::user()->isSuperAdmin() && !Auth::user()->isHrAdmin())) {
            abort(403, 'Access restricted to Admin.');
        }
    }

    public function index()
    {
        $this->ensureAccountManager();
        $query = User::orderBy('id');
        if (Auth::user()->isHrAdmin()) {
            $query->where('role', '!=', 'super_admin');
        }
        $users = $query->get();
        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $this->ensureAccountManager();
        $allowedRoles = Auth::user()->isSuperAdmin() ? 'super_admin,hr_admin,division_head' : 'hr_admin,division_head';
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:4',
            'role' => 'required|in:' . $allowedRoles,
            'department' => 'nullable|string|max:255',
            'division' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->plain_password = $validated['password'];
        $user->role = $validated['role'];
        $user->department = $validated['department'] ?? null;
        $user->division = $validated['division'] ?? null;
        $user->position = $validated['position'] ?? null;
        $user->save();

        app(GoogleSheetsSyncService::class)->syncUsersSheetAsync();

        return redirect()->route('manajemen-akun.index')->with('success', 'User account created successfully.');
    }

    public function update(Request $request, int $id)
    {
        $this->ensureAccountManager();
        $user = User::findOrFail($id);
        if (Auth::user()->isHrAdmin() && $user->isSuperAdmin()) {
            abort(403, 'HR Admin cannot modify Super Admin accounts.');
        }
        $allowedRoles = Auth::user()->isSuperAdmin() ? 'super_admin,hr_admin,division_head' : 'hr_admin,division_head';
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:4',
            'role' => 'required|in:' . $allowedRoles,
            'department' => 'nullable|string|max:255',
            'division' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $user->plain_password = $validated['password'];
        }
        $user->role = $validated['role'];
        $user->department = $validated['department'] ?? null;
        $user->division = $validated['division'] ?? null;
        $user->position = $validated['position'] ?? null;
        $user->save();

        app(GoogleSheetsSyncService::class)->syncUsersSheetAsync();

        return redirect()->route('manajemen-akun.index')->with('success', 'User account updated successfully.');
    }

    public function destroy(int $id)
    {
        $this->ensureAccountManager();
        if (Auth::id() === $id) {
            return redirect()->route('manajemen-akun.index')->with('error', 'You cannot delete your own active account.');
        }
        $user = User::findOrFail($id);
        if (Auth::user()->isHrAdmin() && $user->isSuperAdmin()) {
            abort(403, 'HR Admin cannot delete Super Admin accounts.');
        }
        $user->delete();

        app(GoogleSheetsSyncService::class)->syncUsersSheetAsync();

        return redirect()->route('manajemen-akun.index')->with('success', 'User account deleted successfully.');
    }
}
