@php
    $fmt = fn ($value, $kind) => match ($kind) {
        'money' => '₱' . number_format((float) $value, 2),
        'int' => number_format((int) $value),
        default => $value,
    };
@endphp

<div class="cards report-summary">
    @foreach ($report['summary'] as [$label, $value, $kind])
        <div class="card"><span>{{ $label }}</span><strong>{{ $fmt($value, $kind) }}</strong></div>
    @endforeach
</div>

<div class="card wide">
    <table>
        <tr>
            @foreach ($report['columns'] as [$heading, $kind])
                <th @if (in_array($kind, ['int', 'money'])) style="text-align:right" @endif>{{ $heading }}</th>
            @endforeach
        </tr>
        @forelse ($report['rows'] as $row)
            <tr>
                @foreach ($row as $i => $value)
                    @php $kind = $report['columns'][$i][1]; @endphp
                    <td @if (in_array($kind, ['int', 'money'])) style="text-align:right" @endif>{{ $fmt($value, $kind) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($report['columns']) }}">No records found for this report.</td></tr>
        @endforelse
    </table>
</div>
