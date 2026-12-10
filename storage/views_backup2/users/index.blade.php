@extends('layouts.app')

@section('title', 'Users')

@section('content')
<div>Dashboard / Users</div>
<div class="bar-top">
    <h1>Users</h1>
    <a class="btn gold" href="{{ route('users.create') }}">+ Add User</a>
</div>

<div class="card">
    <form class="filters" method="GET" action="{{ route('users.index') }}">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, username or email">
        <select name="role">
            <option value="">All roles</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="staff" @selected(request('role') === 'staff')>Staff</option>
        </select>
        <select name="is_active">
            <option value="">All status</option>
            <option value="1" @selected(request('is_active') === '1')>Active</option>
            <option value="0" @selected(request('is_active') === '0')>Inactive</option>
        </select>
        <select name="sort">
            <option value="name" @selected($sort === 'name')>Sort: Name</option>
            <option value="username" @selected($sort === 'username')>Sort: Username</option>
            <option value="created_at" @selected($sort === 'created_at')>Sort: Date added</option>
        </select>
        <select name="direction">
            <option value="asc" @selected($direction === 'asc')>Ascending</option>
            <option value="desc" @selected($direction === 'desc')>Descending</option>
        </select>
        <button type="submit">Apply</button>
        <a class="btn gold" href="{{ route('users.index') }}">Reset</a>
    </form>

    <table>
        <tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
        @forelse ($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->username }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ ucfirst($user->role) }}</td>
                <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                <td class="actions">
                    <a class="btn" href="{{ route('users.show', $user) }}">View</a>
                    <a class="btn gold" href="{{ route('users.edit', $user) }}">Edit</a>
                    <form method="POST" action="{{ route('users.toggle', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Deactivate' : 'Activate' }} this account?')">
                        @csrf
                        <button type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                    <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                        @csrf
                        @method('DELETE')
                        <button class="red" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No users found.</td></tr>
        @endforelse
    </table>

    {{ $users->links('crud.pagination') }}
</div>
@endsection
