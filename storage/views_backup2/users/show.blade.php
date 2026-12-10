@extends('layouts.app')

@section('title', 'User Details')

@section('content')
<div>Dashboard / <a href="{{ route('users.index') }}">Users</a> / View</div>
<h1>User Details</h1>

<div class="card">
    <table>
        <tr><th>Full Name</th><td>{{ $user->name }}</td></tr>
        <tr><th>Username</th><td>{{ $user->username }}</td></tr>
        <tr><th>Email</th><td>{{ $user->email }}</td></tr>
        <tr><th>Role</th><td>{{ ucfirst($user->role) }}</td></tr>
        <tr><th>Account Status</th><td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td></tr>
        <tr><th>Sales Processed</th><td>{{ $salesCount }}</td></tr>
        <tr><th>Purchases Created</th><td>{{ $purchasesCount }}</td></tr>
        <tr><th>Date Added</th><td>{{ $user->created_at->format('M d, Y') }}</td></tr>
    </table>
</div>

<p>
    <a class="btn gold" href="{{ route('users.edit', $user) }}">Edit</a>
    <a class="btn" href="{{ route('users.index') }}">Back</a>
</p>
@endsection
