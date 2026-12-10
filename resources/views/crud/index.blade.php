@extends('layouts.app')

@section('title', $title)

@section('content')
@php
    $lowLimit = 10; // stock nga ubos pa o parehas aning numero = amber (siguroha nga parehas sa Dashboard)
@endphp

<div class="crud">
    <div class="crud-top">
        <span class="crud-count">
            @if (method_exists($items, 'total')) {{ number_format($items->total()) }} {{ \Illuminate\Support\Str::plural('record', $items->total()) }} @endif
        </span>
        <a class="crud-add" href="{{ route($route . '.create') }}">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Add {{ $singular }}
        </a>
    </div>

    <div class="crud-panel">
        <form class="crud-filters" method="GET" action="{{ route($route . '.index') }}">
            <input class="crud-search" type="text" name="search" value="{{ request('search') }}" placeholder="Search...">
            @foreach ($filters as $name => [$all, $options])
                <select name="{{ $name }}">
                    <option value="">{{ $all }}</option>
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>
                    @endforeach
                </select>
            @endforeach
            <select name="sort">
                @foreach ($sorts as $value => $text)
                    <option value="{{ $value }}" @selected($sort === $value)>Sort: {{ $text }}</option>
                @endforeach
            </select>
            <select name="direction">
                <option value="asc" @selected($direction === 'asc')>Ascending</option>
                <option value="desc" @selected($direction === 'desc')>Descending</option>
            </select>
            <button class="crud-apply" type="submit">Apply</button>
            <a class="crud-reset" href="{{ route($route . '.index') }}">Reset</a>
        </form>

        <div class="crud-tablewrap">
            <table class="crud-table">
                <thead>
                    <tr>
                        @foreach (array_keys($columns) as $heading)
                            <th class="{{ in_array(strtolower($heading), ['price', 'stock']) ? 'r' : '' }}">{{ $heading }}</th>
                        @endforeach
                        <th class="r">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach ($columns as $heading => $column)
                            @php
                                $value = $column($item);
                                $key   = strtolower($heading);
                            @endphp
                            <td class="{{ in_array($key, ['price', 'stock']) ? 'r' : '' }}">
                                @if (is_array($value))
                                    @if ($value['image'])
                                        <img class="crud-thumb" src="{{ asset('storage/' . $value['image']) }}" alt="">
                                    @else
                                        <span class="crud-thumb crud-thumb-empty">&#9835;</span>
                                    @endif
                                @elseif ($key === 'status')
                                    <span class="crud-badge {{ strtolower((string) $value) === 'active' ? 'ok' : 'off' }}">{{ $value }}</span>
                                @elseif ($key === 'stock' && is_numeric($value))
                                    <span class="crud-stock {{ $value <= 0 ? 'out' : ($value <= $lowLimit ? 'low' : '') }}">{{ $value }}</span>
                                @elseif ($key === 'name')
                                    <span class="crud-name">{{ $value }}</span>
                                @elseif ($key === 'sku')
                                    <span class="crud-sku">{{ $value }}</span>
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                        <td class="r">
                            <div class="crud-actions">
                                <a class="crud-ic view" href="{{ route($route . '.show', $item->id) }}" title="View" aria-label="View">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                                <a class="crud-ic edit" href="{{ route($route . '.edit', $item->id) }}" title="Edit" aria-label="Edit">
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                </a>
                                <form method="POST" action="{{ route($route . '.destroy', $item->id) }}" onsubmit="return confirm('Delete this record?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="crud-ic del" type="submit" title="Delete" aria-label="Delete">
                                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14zM10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 1 }}" class="crud-empty">No records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="crud-pager">{{ $items->links('crud.pagination') }}</div>
    </div>
</div>

<style>
    .crud { --maroon:#7a0a26; --maroon-dark:#4a0d1c; --gold:#C49A42; --ink:#2b1a20; --muted:#8a7d82; --line:#efe9ea; color: var(--ink); }
    .crud, .crud * { box-sizing: border-box; }

    .crud .crud-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .crud .crud-count { font-size: .9rem; color: var(--muted); font-weight: 500; }
    .crud .crud-add {
        display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px;
        background: var(--gold); color: #fff; font-weight: 600; font-size: .9rem; text-decoration: none;
        box-shadow: 0 4px 12px rgba(196,154,66,.35); transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .crud .crud-add:hover { background: #b38a37; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(196,154,66,.45); }

    .crud .crud-panel {
        background: #fff; border-radius: 16px; padding: 22px; border: 1px solid var(--line);
        box-shadow: 0 1px 2px rgba(74,13,28,.04), 0 8px 24px rgba(74,13,28,.04);
    }

    /* Filters */
    .crud .crud-filters { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 20px; align-items: center; }
    .crud .crud-filters input, .crud .crud-filters select {
        height: 42px; padding: 0 14px; border: 1px solid #e6dde0; border-radius: 10px; background: #fff;
        font: inherit; font-size: .88rem; color: var(--ink); margin: 0; transition: border-color .15s, box-shadow .15s;
    }
    .crud .crud-filters .crud-search { flex: 1 1 220px; min-width: 180px; }
    .crud .crud-filters input:focus, .crud .crud-filters select:focus {
        outline: none; border-color: var(--maroon); box-shadow: 0 0 0 3px rgba(122,10,38,.12);
    }
    .crud .crud-apply, .crud .crud-reset {
        height: 42px; padding: 0 20px; border-radius: 10px; font: inherit; font-size: .88rem; font-weight: 600;
        display: inline-flex; align-items: center; justify-content: center; text-decoration: none; cursor: pointer; margin: 0;
        transition: all .15s ease;
    }
    .crud .crud-apply { background: var(--maroon); color: #fff; border: 1px solid var(--maroon); }
    .crud .crud-apply:hover { background: var(--maroon-dark); border-color: var(--maroon-dark); }
    .crud .crud-reset { background: #fff; color: var(--maroon); border: 1px solid #e6dde0; }
    .crud .crud-reset:hover { background: #fbf6f7; border-color: var(--maroon); }

    /* Table */
    .crud .crud-tablewrap { overflow-x: auto; }
    .crud .crud-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    .crud .crud-table thead th {
        text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted);
        font-weight: 600; padding: 0 12px 12px; border-bottom: 1px solid var(--line); white-space: nowrap; background: transparent;
    }
    .crud .crud-table td { padding: 12px; border-bottom: 1px solid #f6f1f2; vertical-align: middle; background: transparent; }
    .crud .crud-table tbody tr { transition: background .12s ease; }
    .crud .crud-table tbody tr:hover td { background: #fbf8f8; }
    .crud .crud-table tbody tr:last-child td { border-bottom: 0; }
    .crud .crud-table .r { text-align: right; }
    .crud .crud-empty { text-align: center; color: var(--muted); padding: 40px 12px; }

    .crud .crud-name { font-weight: 600; color: var(--maroon-dark); }
    .crud .crud-sku  { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; color: #6b5a60; }

    .crud .crud-thumb {
        width: 48px; height: 48px; object-fit: contain; border-radius: 10px; background: #faf7f7;
        border: 1px solid var(--line); padding: 3px; display: block;
    }
    .crud .crud-thumb-empty { display: grid; place-items: center; color: var(--gold); font-size: 1.2rem; }

    /* Badges */
    .crud .crud-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: .75rem; font-weight: 600; }
    .crud .crud-badge.ok  { background: #e6f6ec; color: #1e7a42; }
    .crud .crud-badge.off { background: #f0eced; color: #7a6d72; }
    .crud .crud-stock { font-weight: 600; }
    .crud .crud-stock.low { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #fff4db; color: #a86b00; }
    .crud .crud-stock.out { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #fde8ea; color: #c0293b; }

    /* Action icons */
    .crud .crud-actions { display: inline-flex; gap: 6px; align-items: center; justify-content: flex-end; }
    .crud .crud-actions form { margin: 0; display: inline-flex; }
    .crud .crud-ic {
        width: 34px; height: 34px; border-radius: 9px; display: inline-grid; place-items: center; padding: 0; margin: 0;
        border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all .15s ease; background: transparent;
    }
    .crud .crud-ic.view { color: var(--maroon);  background: rgba(122,10,38,.08); }
    .crud .crud-ic.edit { color: #9a7425;        background: rgba(196,154,66,.16); }
    .crud .crud-ic.del  { color: #c0293b;        background: #fde8ea; }
    .crud .crud-ic.view:hover { background: var(--maroon); color: #fff; }
    .crud .crud-ic.edit:hover { background: var(--gold);   color: #fff; }
    .crud .crud-ic.del:hover  { background: #c0293b;       color: #fff; }

    .crud .crud-pager { margin-top: 18px; }
</style>
@endsection