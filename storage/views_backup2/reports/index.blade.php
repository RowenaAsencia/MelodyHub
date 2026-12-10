@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<div>Dashboard / Reports</div>
<h1>Reports</h1>

@foreach ($groups as $group => $reports)
    <h2 style="margin-top:20px">{{ $group }}</h2>
    <div class="cards">
        @foreach ($reports as $slug => $title)
            <a class="card" href="{{ route('reports.show', $slug) }}" style="text-decoration:none;color:inherit">
                <strong style="font-size:17px;margin:0">{{ $title }}</strong>
                <span style="color:#777;font-size:13px">View, print or export</span>
            </a>
        @endforeach
    </div>
@endforeach
@endsection
