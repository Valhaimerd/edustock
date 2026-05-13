<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $result['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 11px; }
        header { border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 18px; }
        h1 { margin: 0; font-size: 22px; }
        h2 { margin: 4px 0 0; font-size: 15px; color: #047857; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; vertical-align: top; }
        th { background: #ecfdf5; text-align: left; }
        .meta, .summary { margin-top: 10px; }
        .summary span { display: inline-block; margin-right: 18px; }
        footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 8px; font-size: 10px; color: #475569; }
        .signature { margin-top: 36px; width: 240px; border-top: 1px solid #0f172a; padding-top: 6px; text-align: center; }
    </style>
</head>
<body>
    <header>
        <h1>EduStock</h1>
        <h2>{{ $result['title'] }}</h2>
        <div class="meta">
            Generated: {{ $result['generated_at']->format('Y-m-d H:i') }}<br>
            Prepared by: {{ $user->name }}<br>
            Filters:
            @forelse ($result['filters'] as $key => $value)
                {{ $key }}={{ $value }}@if (! $loop->last), @endif
            @empty
                none
            @endforelse
        </div>
    </header>

    <div class="summary">
        @foreach ($result['summary'] as $label => $value)
            <span><strong>{{ $label }}:</strong> {{ $value }}</span>
        @endforeach
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($result['headings'] as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($result['rows'] as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($result['headings']) }}">No records match this report filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature">Prepared By / Signature</div>

    <footer>
        EduStock report output · Generation date {{ $result['generated_at']->format('Y-m-d') }} · Page numbers are applied by the PDF viewer when printed.
    </footer>
</body>
</html>
