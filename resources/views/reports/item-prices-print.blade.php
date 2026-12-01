<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل أسعار شراء الأصناف</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; }
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #ece7d8; color: var(--navy); }
        .sheet { width: 277mm; margin: 12px auto; background: #fff; padding: 10mm 12mm; box-shadow: 0 10px 30px rgba(0,0,0,.1); }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:14px;
            background:#1a2140; color:#fff; border-radius:16px;
            padding:12px 16px; margin-bottom:12px; border-bottom:4px solid var(--gold);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .logo-box { width:96px; height:96px; background:#fff; border-radius:16px; display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0; }
        .head img { max-height:80px; max-width:80px; }
        .brand h1 { margin:0; font-size:22px; }
        .brand .tag { color:#f0d39a; font-weight:700; font-size:12px; }
        .period { background:rgba(255,255,255,.12); border:1px solid rgba(240,211,154,.4); color:#f0d39a; border-radius:999px; padding:4px 12px; font-weight:800; font-size:12px; margin-top:6px; display:inline-block; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cfc19a; padding:6px 5px; text-align:center; font-size:12px; }
        th { background:var(--navy); color:#f0d39a; }
        tbody tr:nth-child(even) td { background:#fbf8ef; }
        tfoot td { background:#fff8e8; font-weight:800; }
        .empty { padding:28px; text-align:center; font-weight:800; color:#5c5133; }
        .note { margin-top:10px; font-size:11px; color:#5c5133; }
        .no-print { position:fixed; top:12px; left:12px; }
        .no-print button { background:var(--navy); color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; }
        @page { size: A4 landscape; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff; margin:0; }
            .sheet { margin:0; width:100%; max-width:100%; min-height:0; box-shadow:none; padding:10mm 12mm; }
            .no-print { display:none !important; }
        }
    </style>
    @include('partials.print-css')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة</button></div>
    <div class="sheet">
        <div class="head">
            <div class="brand">
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
                <div class="period">سجل أسعار شراء الأصناف — {{ $from }} → {{ $to }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد"></div>
        </div>
        <div class="kpis" style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:0 0 12px">
            <div style="background:#fff8e8;border:1px solid #ead9a6;border-radius:12px;padding:8px;text-align:center"><span style="display:block;font-size:11px;font-weight:800">عدد الحركات</span><strong>{{ $totals['count'] }}</strong></div>
            <div style="background:#fff8e8;border:1px solid #ead9a6;border-radius:12px;padding:8px;text-align:center"><span style="display:block;font-size:11px;font-weight:800">الكميات</span><strong>@money($totals['qty'])</strong></div>
            <div style="background:#fff8e8;border:1px solid #ead9a6;border-radius:12px;padding:8px;text-align:center"><span style="display:block;font-size:11px;font-weight:800">الإجمالي الأصلي</span><strong>@money($totals['cost'])</strong></div>
            <div style="background:#fff8e8;border:1px solid #ead9a6;border-radius:12px;padding:8px;text-align:center"><span style="display:block;font-size:11px;font-weight:800">إجمالي الأرباح</span><strong>@money($totals['profit'])</strong></div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الصنف</th>
                    <th>التاريخ</th>
                    <th>الفاتورة</th>
                    <th>المورد</th>
                    <th>المشروع</th>
                    <th>الكمية</th>
                    <th>السعر الأصلي</th>
                    <th>نسبة الربح</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->item->name ?? '—' }}</td>
                        <td>{{ optional($row->invoice?->invoice_date)->format('Y-m-d') }}</td>
                        <td>{{ $row->invoice->number ?? '—' }}</td>
                        <td>{{ $row->supplierName() }}</td>
                        <td>{{ $row->invoice->project->name ?? '—' }}</td>
                        <td>@money($row->quantity)</td>
                        <td>@money($row->unit_cost)</td>
                        <td>{{ \App\Support\Money::format($row->profit_percent) }}%</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="9">لا توجد أسعار شراء مسجّلة خلال الفترة المحددة</td></tr>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="6">عدد الحركات</td>
                        <td colspan="3">{{ $rows->count() }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
        <div class="note">تقرير صادر من منظومة إمداد. يعرض سعر شراء كل صنف في كل فاتورة خلال الفترة.</div>
    </div>
    @include('partials.print-close')
</body>
</html>
