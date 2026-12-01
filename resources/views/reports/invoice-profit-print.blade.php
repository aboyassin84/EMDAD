<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير نسبة ربح كل فاتورة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; }
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #ece7d8; color: var(--navy); }
        .sheet { width: 277mm; margin: 12px auto; background: #fff; padding: 10mm 12mm; box-shadow: 0 10px 30px rgba(0,0,0,.1); }
        .head { display:flex; justify-content:space-between; align-items:center; background:#1a2140; color:#fff; border-radius:16px; padding:12px 16px; border-bottom:4px solid var(--gold); }
        .brand h1 { margin:0; font-size:22px; }
        .brand .tag { color:#f0d39a; font-weight:700; font-size:12px; }
        .logo-box { width:92px; height:92px; background:#fff; border-radius:16px; display:flex; align-items:center; justify-content:center; padding:6px; }
        .logo-box img { max-width:100%; max-height:100%; }
        .seal { margin:12px auto; width:fit-content; background:#1a2140; color:#f0d39a; padding:6px 18px; border-radius:999px; font-weight:800; }
        .kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin:0 0 12px; }
        .kpis div { border-radius:12px; padding:10px 8px; text-align:center; background:#fff8e8; border:1px solid #ead9a6; }
        .kpis span { display:block; font-size:11px; font-weight:800; }
        .kpis strong { font-size:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #d9cc9e; padding:6px 4px; text-align:center; font-size:11px; }
        th { background:#1a2140; color:#f0d39a; }
        tfoot td { background:#fff8e8; font-weight:800; }
        .no-print { position:fixed; top:12px; left:12px; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; }
        @page { size: A4 landscape; margin: 0; }
        @media print { html, body { background:#fff; } .sheet { margin:0; box-shadow:none; width:297mm; } .no-print { display:none !important; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة</button></div>
    <div class="sheet">
        <div class="head">
            <div class="brand">
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
        </div>
        <div class="seal">تقرير نسبة ربح كل فاتورة — {{ $from }} → {{ $to }}</div>
        <div class="kpis">
            <div><span>الإجمالي الأصلي</span><strong>@money($totals['cost'])</strong></div>
            <div><span>إجمالي الأرباح</span><strong>@money($totals['profit'])</strong></div>
            <div><span>بعد الربح</span><strong>@money($totals['after'])</strong></div>
            <div><span>متوسط النسبة</span><strong>@money($totals['percent']) %</strong></div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th><th>الرقم</th><th>التاريخ</th><th>المشروع</th><th>المورد</th><th>الأصلي</th><th>الربح</th><th>بعد الربح</th><th>%</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $invoice->number }}</td>
                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                        <td>{{ $invoice->project->name ?? '—' }}</td>
                        <td>{{ $invoice->suppliersLabel() }}</td>
                        <td>@money($invoice->total_cost)</td>
                        <td>@money($invoice->total_profit)</td>
                        <td>@money($invoice->total_after_profit)</td>
                        <td>@money($invoice->profit_percent) %</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">الإجمالي ({{ $totals['count'] }})</td>
                    <td>@money($totals['cost'])</td>
                    <td>@money($totals['profit'])</td>
                    <td>@money($totals['after'])</td>
                    <td>@money($totals['percent']) %</td>
                </tr>
            </tfoot>
        </table>
    </div>
</body>
</html>
