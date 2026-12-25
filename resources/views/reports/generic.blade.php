<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — SCARLET</title>
    <style>
        @font-face { font-family: 'ScarletArabic'; src: url('{{ \App\Support\PdfSupport::arabicFontUri() }}') format('truetype'); font-weight: normal; }
        @font-face { font-family: 'ScarletArabic'; src: url('{{ \App\Support\PdfSupport::arabicBoldFontUri() }}') format('truetype'); font-weight: bold; }
        body { font-family: 'ScarletArabic', 'DejaVu Sans', sans-serif; direction: rtl; font-size: 10px; color: #1e293b; }
        h1 { color: #b91c1c; margin: 0 0 4px; font-size: 18px; }
        .meta { color: #64748b; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0f172a; color: #fff; padding: 6px; text-align: right; font-weight: bold; }
        td { border-bottom: 1px solid #e2e8f0; padding: 5px 6px; }
        tr:nth-child(even) td { background: #f8fafc; }
        .totals { margin-top: 12px; padding: 8px; background: #fef2f2; border: 1px solid #fecaca; }
        .footer { margin-top: 20px; text-align: center; color: #94a3b8; font-size: 8px; }
    </style>
</head>
<body>
    <h1>SCARLET — {{ $title }}</h1>
    <div class="meta">من {{ $from }} إلى {{ $to }} | تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
    <table>
        <thead><tr>@foreach ($data['headings'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($data['rows'] as $row)
                <tr>@foreach ((array) $row as $value)<td>{{ is_numeric($value) ? number_format((float) $value, 2) : $value }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ max(1, count($data['headings'])) }}" style="text-align:center">لا توجد بيانات للفترة المحددة</td></tr>
            @endforelse
        </tbody>
    </table>
    @if (! empty($data['totals']))
        <div class="totals">
            @foreach ($data['totals'] as $key => $value)
                <strong>{{ $key }}: {{ is_numeric($value) ? number_format((float) $value, 2) : $value }}</strong> &nbsp;
            @endforeach
        </div>
    @endif
    <div class="footer">نظام سكارلت لإدارة مكاتب المحاماة — تقرير رسمي</div>
</body>
</html>
