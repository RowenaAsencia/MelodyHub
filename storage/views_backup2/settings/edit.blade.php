@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div>Dashboard / Settings</div>
<h1>Settings</h1>

<form class="card form" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <label for="store_name">Store Name</label>
    <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? 'MELODYHUB') }}" required>

    <label for="store_logo">Store Logo</label>
    @if (! empty($settings['store_logo']))
        <img class="big" src="{{ asset('storage/' . $settings['store_logo']) }}" alt="Store logo" style="margin-bottom:8px">
        <label style="display:inline"><input type="checkbox" name="remove_logo" value="1" style="width:auto"> Remove current logo</label>
    @endif
    <input id="store_logo" type="file" name="store_logo" accept=".jpg,.jpeg,.png,.webp">

    <label for="store_address">Store Address</label>
    <textarea id="store_address" name="store_address" rows="2">{{ old('store_address', $settings['store_address'] ?? '') }}</textarea>

    <label for="contact_number">Contact Number</label>
    <input id="contact_number" type="text" name="contact_number" value="{{ old('contact_number', $settings['contact_number'] ?? '') }}">

    <label for="store_email">Email Address</label>
    <input id="store_email" type="email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}">

    <label for="low_stock_threshold">Default Low Stock Level (used for new products)</label>
    <input id="low_stock_threshold" type="number" min="0" step="1" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold'] ?? 5) }}" required>

    <p>
        <button type="submit">Save Settings</button>
        <a class="btn gold" href="{{ route('profile.edit') }}">My Profile &amp; Password</a>
    </p>
</form>
@endsection
