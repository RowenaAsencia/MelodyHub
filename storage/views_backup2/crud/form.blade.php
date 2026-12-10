@extends('layouts.app')

@section('title', ($item ? 'Edit ' : 'Add ') . $singular)

@section('content')
<div>Dashboard / {{ $title }} / {{ $item ? 'Edit' : 'Add' }}</div>
<h1>{{ $item ? 'Edit' : 'Add' }} {{ $singular }}</h1>

<form class="card form" method="POST" enctype="multipart/form-data"
      action="{{ $item ? route($route . '.update', $item->id) : route($route . '.store') }}">
    @csrf
    @if ($item) @method('PUT') @endif

    @foreach ($fields as $name => $field)
        @php($current = old($name, $item ? $item->$name : ($field['default'] ?? '')))
        <label for="{{ $name }}">{{ $field['label'] }}</label>
        @if ($field['type'] === 'textarea')
            <textarea id="{{ $name }}" name="{{ $name }}" rows="3">{{ $current }}</textarea>
        @elseif ($field['type'] === 'select')
            <select id="{{ $name }}" name="{{ $name }}">
                <option value="">-- Select --</option>
                @foreach ($field['options'] as $value => $text)
                    <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
        @elseif ($field['type'] === 'file')
            @if ($item && $item->$name) <img class="thumb" src="{{ asset('storage/' . $item->$name) }}" alt=""> @endif
            <input id="{{ $name }}" type="file" name="{{ $name }}" accept=".jpg,.jpeg,.png,.webp">
        @else
            <input id="{{ $name }}" type="{{ $field['type'] }}" name="{{ $name }}" value="{{ $current }}"
                   @if ($field['type'] === 'number') min="0" step="{{ $field['step'] }}" @endif>
        @endif
    @endforeach

    <p>
        <button type="submit">Save</button>
        <a class="btn gold" href="{{ route($route . '.index') }}">Cancel</a>
    </p>
</form>
@endsection
