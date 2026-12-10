<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** User accounts. Admin only (the route group checks this). */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $term = '%' . $request->string('search') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('username', 'like', $term)->orWhere('email', 'like', $term));
        }
        if (in_array($request->query('role'), ['admin', 'staff'], true)) {
            $query->where('role', $request->query('role'));
        }
        if (in_array($request->query('is_active'), ['0', '1'], true)) {
            $query->where('is_active', $request->query('is_active'));
        }

        $sort = in_array($request->query('sort'), ['name', 'username', 'created_at'], true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return view('users.index', [
            'users' => $query->orderBy($sort, $direction)->paginate(10)->withQueryString(),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function create()
    {
        return view('users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null) + [
            'password' => 'required|string|min:8|max:255|confirmed',
        ]);

        User::create($data);

        return redirect()->route('users.index')->with('success', 'User added successfully.');
    }

    public function show(User $user)
    {
        return view('users.show', [
            'user' => $user,
            'salesCount' => $user->sales()->count(),
            'purchasesCount' => $user->purchases()->count(),
        ]);
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user));

        $this->guard($user, $data['role'], (bool) $data['is_active']);
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function toggle(User $user)
    {
        $this->guard($user, $user->role, ! $user->is_active);
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'User activated successfully.' : 'User deactivated successfully.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate(['new_password' => 'required|string|min:8|max:255|confirmed']);

        $user->update(['password' => $data['new_password']]);

        return back()->with('success', 'Password reset successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($this->isLastAdmin($user)) {
            return back()->with('error', 'The last active admin account cannot be deleted.');
        }
        if ($user->sales()->exists() || $user->purchases()->exists() || StockMovement::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'This user has transaction history and cannot be deleted. Deactivate the account instead.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }

    private function rules(?User $user): array
    {
        return [
            'name' => 'required|string|max:255',
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'role' => 'required|in:admin,staff',
            'is_active' => 'required|boolean',
        ];
    }

    // Stops an admin from locking everyone out.
    private function guard(User $user, string $newRole, bool $newActive): void
    {
        $losesAdmin = $user->role === 'admin' && $user->is_active && ($newRole !== 'admin' || ! $newActive);

        if ($losesAdmin && $user->id === auth()->id()) {
            throw ValidationException::withMessages(['role' => 'You cannot deactivate or demote your own admin account.']);
        }
        if ($losesAdmin && $this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['role' => 'There must always be at least one active admin.']);
        }
    }

    private function isLastAdmin(User $user): bool
    {
        return $user->role === 'admin' && $user->is_active
            && ! User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->exists();
    }
}
