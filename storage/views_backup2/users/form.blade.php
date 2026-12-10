@extends('layouts.app')

@section('title', $user ? 'Edit User' : 'Add User')

@section('content')
<div>Dashboard / <a href="{{ route('users.index') }}">Users</a> / {{ $user ? 'Edit' : 'Add' }}</div>
<h1>{{ $user ? 'Edit' : 'Add' }} User</h1>

<form class="card form" method="POST" action="{{ $user ? route('users.update', $user) : route('users.store') }}">
    @csrf
    @if ($user) @method('PUT') @endif

    <label for="name">Full Name</label>
    <input id="name" type="text" name="name" value="{{ old('name', $user?->name) }}" required>

    <label for="username">Username</label>
    <input id="username" type="text" name="username" value="{{ old('username', $user?->username) }}" required>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email', $user?->email) }}" required>

    @unless ($user)
        <label for="password">Password (at least 8 characters)</label>
        <input id="password" type="password" name="password" required>

        <label for="password_confirmation">Confirm Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required>
    @endunless

    <label for="role">Role</label>
    <select id="role" name="role">
        @foreach (['staff' => 'Staff', 'admin' => 'Admin'] as $value => $text)
            <option value="{{ $value }}" @selected(old('role', $user?->role ?? 'staff') === $value)>{{ $text }}</option>
        @endforeach
    </select>

    <label for="is_active">Account Status</label>
    <select id="is_active" name="is_active">
        <option value="1" @selected((string) old('is_active', $user ? (int) $user->is_active : 1) === '1')>Active</option>
        <option value="0" @selected((string) old('is_active', $user ? (int) $user->is_active : 1) === '0')>Inactive</option>
    </select>

    <p>
        <button type="submit">Save</button>
        <a class="btn gold" href="{{ route('users.index') }}">Cancel</a>
    </p>
</form>

@if ($user)
    <form class="card form wide" method="POST" action="{{ route('users.reset-password', $user) }}">
        @csrf
        <h2>Reset Password</h2>

        <label for="new_password">New Password (at least 8 characters)</label>
        <input id="new_password" type="password" name="new_password" required>

        <label for="new_password_confirmation">Confirm New Password</label>
        <input id="new_password_confirmation" type="password" name="new_password_confirmation" required>

        <p><button type="submit" onclick="return confirm('Reset the password of this user?')">Reset Password</button></p>
    </form>
@endif
@endsection
