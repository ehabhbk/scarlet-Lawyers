<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير الجلسة {{ $session->code }} — SCARLET</title>
    <style>
        @font-face { font-family: 'ScarletArabic'; src: url('{{ \App\Support\PdfSupport::arabicFontUri() }}') format('truetype'); }
        body { font-family: 'ScarletArabic', 'DejaVu Sans', sans-serif; direction: rtl; font-size: 11px; color: #1e293b; }
        h1 { color: #b91c1c; font-size: 18px; border-bottom: 2px solid #b91c1c; padding-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: right; vertical-align: top; }
        th { background: #0f172a; color: #fff; width: 25%; }
        .section { margin-top: 16px; background: #f8fafc; padding: 10px; border: 1px solid #e2e8f0; }
        .section h3 { margin: 0 0 6px; color: #b91c1c; }
    </style>
</head>
<body>
    <h1>SCARLET — تقرير الجلسة {{ $session->code }}</h1>
    <table>
        <tr><th>رقم القضية</th><td>{{ $session->case?->code }}</td><th>عنوان القضية</th><td>{{ $session->case?->title }}</td></tr>
        <tr><th>الموكل</th><td>{{ $session->case?->client?->name }}</td><th>المحامي المسؤول</th><td>{{ $session->lawyer?->full_name ?? $session->case?->lawyer?->full_name }}</td></tr>
        <tr><th>المحكمة</th><td>{{ $session->court_name }}</td><th>القاضي</th><td>{{ $session->judge_name }}</td></tr>
        <tr><th>التاريخ</th><td>{{ $session->hearing_date }}</td><th>الوقت</th><td>{{ $session->hearing_time }}</td></tr>
        <tr><th>نوع الجلسة</th><td>{{ $session->type }}</td><th>الحالة</th><td>{{ $session->status }}</td></tr>
        <tr><th>أتعاب الجلسة</th><td>{{ number_format((float) $session->fee, 2) }}</td><th>المصروفات</th><td>{{ number_format((float) $session->expenses, 2) }}</td></tr>
    </table>
    <div class="section"><h3>ملخص وقائع الجلسة</h3>{{ $session->summary }}</div>
    <div class="section"><h3>أقوال الأطراف</h3>{{ $session->parties_statements }}</div>
    <div class="section"><h3>طلبات المحامين</h3>{{ $session->lawyer_requests }}</div>
    <div class="section"><h3>قرار المحكمة</h3>{{ $session->court_decision }}</div>
    <div class="section"><h3>النتيجة والتأجيل</h3>
        @if($session->postponed)
            تم التأجيل لسبب: {{ $session->postpone_reason }} — الموعد المقترح (غير معتمد): {{ $session->next_hearing_date }}
        @else
            {{ $session->outcome }}
        @endif
    </div>
</body>
</html>
