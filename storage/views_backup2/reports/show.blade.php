@extends('layouts.app')

@section('title', $report['title'])

@section('content')
@php $query = request()->query(); @endphp
<div>Dashboard / <a href="{{ route('reports.index') }}">Reports</a> / {{ $report['title'] }}</div>
<div class="bar-top">
    <h1>{{ $report['title'] }}</h1>
    <div class="actions">
        <a class="btn" href="{{ route('reports.print', ['type' => $report['type']] + $query) }}" target="_blank">Print</a>
        <a class="btn" href="{{ route('reports.print', ['type' => $report['type'], 'pdf' => 1] + $query) }}" target="_blank">Export PDF</a>
        <a class="btn gold" href="{{ route('reports.export', ['type' => $report['type']] + $query) }}">Export Excel</a>
    </div>
</div>

<div class="card">
    <form class="filters" method="GET" action="{{ route('reports.show', $report['type']) }}" style="margin-bottom:0">
        @if ($report['filters']['dates'])
            <input type="date" name="date_from" value="{{ $report['from'] }}" title="From date">
            <input type="date" name="date_to" value="{{ $report['to'] }}" title="To date">
        @endif
        @if ($report['filters']['category'])
            <select name="category_id">
                <option value="">All categories</option>
                @foreach ($report['categories'] as $id => $name)
                    <option value="{{ $id }}" @selected((string) $report['category'] === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        @endif
        @if ($report['filters']['status'])
            <select name="status">
                <option value="">All status</option>
                @foreach (['pending', 'ordered', 'received', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected($report['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        @endif
        @if ($report['filters']['search'])
            <input type="text" name="search" value="{{ $report['search'] }}" placeholder="Search...">
        @endif
        <button type="submit">Generate Report</button>
        <a class="btn gold" href="{{ route('reports.show', $report['type']) }}">Reset</a>
    </form>
</div>

<p style="margin:14px 0 10px;color:#555">Period: <b>{{ $report['range'] }}</b></p>

<style>.report-summary .card span{color:#777;font-size:13px}</style>
@include('reports._result')
@endsection
