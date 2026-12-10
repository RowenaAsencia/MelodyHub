<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $report['title'] }}</title>
<style>
*{box-sizing:border-box}body{font-family:Segoe UI,Arial,sans-serif;color:#222;margin:0;padding:24px;font-size:13px}
h1{font-family:Georgia,serif;color:#541C2B;margin:0 0 4px;font-size:24px}.muted{color:#666;margin:2px 0}
.tools{margin-bottom:16px;padding:10px;background:#f7f5f0;border-radius:8px}.tools button,.tools a{font:inherit;padding:7px 14px;margin-right:6px;border:0;border-radius:6px;background:#541C2B;color:#fff;text-decoration:none;cursor:pointer}
.cards{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0}.card{border:1px solid #ddd;border-radius:8px;padding:10px 14px;min-width:150px}
.card span{display:block;color:#666;font-size:12px}.card strong{font-size:18px;color:#541C2B}
table{width:100%;border-collapse:collapse}th,td{padding:6px 8px;border-bottom:1px solid #ddd;text-align:left}th{background:#f1ece2}
@media print{.tools{display:none}body{padding:0}}
</style>
</head>
<body>
<div class="tools">
    <button type="button" onclick="window.print()">Print / Save as PDF</button>
    <span class="muted">To save as PDF, choose "Save as PDF" as the printer.</span>
</div>
<h1>{{ $store }}</h1>
<div style="font-size:18px"><b>{{ $report['title'] }}</b></div>
<div class="muted">Period: {{ $report['range'] }}</div>
<div class="muted">Generated: {{ now()->format('M d, Y h:i A') }} by {{ auth()->user()->name }}</div>

@include('reports._result')

@if ($autoPrint)
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
</body>
</html>
