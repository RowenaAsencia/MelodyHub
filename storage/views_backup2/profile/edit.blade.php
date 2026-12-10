@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div>Dashboard / My Profile</div>
<h1>My Profile</h1>

<form class="card form" method="POST" action="{{ route('profile.update') }}">
    @csrf
    @method('PUT')
    <h2>Profile</h2>

    <label for="name">Full Name</label>
    <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required>

    <label for="username">Username</label>
    <input id="username" type="text" name="username" value="{{ old('username', auth()->user()->username) }}" required>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required>

    <p><button type="submit">Update Profile</button></p>
</form>

<form class="card form wide" method="POST" action="{{ route('profile.password') }}">
    @csrf
    @method('PUT')
    <h2>Change Password</h2>

    <label for="current_password">Current Password</label>
    <input id="current_password" type="password" name="current_password" required>

    <label for="password">New Password (at least 8 characters)</label>
    <input id="password" type="password" name="password" required>

    <label for="password_confirmation">Confirm New Password</label>
    <input id="password_confirmation" type="password" name="password_confirmation" required>

    <p style="margin:12px 0 0"><label style="display:inline"><input type="checkbox" style="width:auto" onclick="['current_password','password','password_confirmation'].forEach(id => document.getElementById(id).type = this.checked ? 'text' : 'password')"> Show passwords</label></p>

    <p><button type="submit">Change Password</button></p>
</form>
@endsection
