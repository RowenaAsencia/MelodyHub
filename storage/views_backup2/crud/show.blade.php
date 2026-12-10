@extends('layouts.app')

@section('title', $singular . ' Details')

@section('content')
<div>Dashboard / {{ $title }} / View</div>
<h1>{{ $singular }} Details</h1>

<div class="card">
    <table>
        @foreach ($fields as $name => $field)
            <tr>
                <th>{{ $field['label'] }}</th>
                <td>
                    @if ($field['type'] === 'file')
                        @if ($item->$name) <img class="big" src="{{ asset('storage/' . $item->$name) }}" alt=""> @else None @endif
                    @elseif ($field['type'] === 'select')
                        {{ $field['options'][$item->$name] ?? 'None' }}
                    @else
                        {{ $item->$name }}
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
</div>

@if ($related)
    <div class="card wide">
        <h2>{{ $related['title'] }}</h2>
        <table>
            <tr>@foreach ($related['headers'] as $heading) <th>{{ $heading }}</th> @endforeach</tr>
            @forelse ($related['rows'] as $row)
                <tr>@foreach ($row as $value) <td>{{ $value }}</td> @endforeach</tr>
            @empty
                <tr><td colspan="{{ count($related['headers']) }}">No records yet.</td></tr>
            @endforelse
        </table>
    </div>
@endif

<p>
    <a class="btn gold" href="{{ route($route . '.edit', $item->id) }}">Edit</a>
    <a class="btn" href="{{ route($route . '.index') }}">Back</a>
</p>
@endsection
