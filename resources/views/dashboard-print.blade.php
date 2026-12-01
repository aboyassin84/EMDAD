<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم منظومة إمداد</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; }
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #e8e4d8; color: var(--navy); }
        .sheet { width: 277mm; margin: 12px auto; background: #fff; padding: 12mm 14mm; box-shadow: 0 10px 30px rgba(0,0,0,.12); }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:12px;
            background: #1a2140; color:#fff; border-radius:14px;
            padding:10px 14px; margin-bottom:10px; border-bottom:4px solid var(--gold);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .logo-box { width:96px; height:96px; background:#fff; border-radius:16px; display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0; }
        .head img { max-height:80px; max-width:80px; }
        .brand h1 { margin: 0; font-size: 20px; }
        .brand .tag { color:#f0d39a; font-weight:700; font-size:12px; }
        .period { background:rgba(255,255,255,.12); border:1px solid rgba(240,211,154,.4); color:#f0d39a; border-radius:999px; padding:4px 10px; font-weight:800; font-size:11px; margin-top:6px; display:inline-block; }
        .kpis { display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:8px; margin-bottom:10px; }
        .kpi {
            border-radius:12px; padding:10px 8px; color:#fff; min-height:76px;
            display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .kpi .l { font-size:11px; opacity:.9; font-weight:700; }
        .kpi .v { font-size:18px; font-weight:800; margin-top:4px; }
        .kpi .s { font-size:10px; margin-top:3px; opacity:.85; }
        .navy { background: #1a2140; }
        .olive { background: #1f4a3a; }
        .gold { background: #c9a227; color:#1a1406; }
        .wine { background: #8a3142; }
        .slate { background: #2d3648; }
        .cream { background: #fff8e8; color:#1a2140; border:1px solid #ead9a6; }
        .grid { display:grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, .8fr); gap:10px; }
        .panel { border:1px solid #ead9a6; border-radius:12px; padding:8px; background:#fffdf8; }
        table { width:100%; border-collapse:collapse; }
        th, td { border: 1px solid #cfc19a; padding:5px 4px; text-align:center; font-size:10.5px; }
        th { background: var(--navy); color:#f0d39a; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        tbody tr:nth-child(even) td { background:#fbf8ef; }
        h3 { margin: 0 0 6px; font-size:13px; }
        .no-print { position:fixed; top:12px; left:12px; }
        .no-print button { background:var(--navy); color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; }
        @page { size: A4 landscape; margin: 0; }
        @media print {
            html, body { height: auto !important; background:#fff; margin:0; overflow:hidden; }
            .sheet { margin:0; width:100%; max-width:100%; min-height:0; box-shadow:none; padding:10mm 12mm; }
            .no-print { display:none !important; }
        }
    </style>
    @include('partials.print-css')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة اللوحة</button></div>
    <div class="sheet">
        <div class="head">
            <div class="brand">
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
                <div class="period">لوحة التحكم — {{ $from }} → {{ $to }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد"></div>
        </div>
        <div class="kpis">
            <div class="kpi navy"><div class="l">رصيد الخزينة</div><div class="v">@money($treasuryBalance)</div><div class="s">الإيداعات @money($depositsTotal)</div></div>
            <div class="kpi olive"><div class="l">إجمالي المسدد</div><div class="v">@money($paidTotal)</div><div class="s">{{ $paidCount }} فاتورة</div></div>
            <div class="kpi gold"><div class="l">المطالبات المستقبلية</div><div class="v">@money($openTotal)</div><div class="s">{{ $openCount }} فاتورة غير مسددة</div></div>
            <div class="kpi slate"><div class="l">مطالبات صادرة</div><div class="v">@money($issuedClaimsTotal)</div><div class="s">{{ $issuedClaimsCount }} مطالبة</div></div>
            <div class="kpi cream"><div class="l">أرباح الفترة</div><div class="v">@money($periodProfit)</div></div>
            <div class="kpi navy"><div class="l">إجمالي الفواتير</div><div class="v">{{ $invoicesCount }}</div><div class="s">{{ $periodCount }} فاتورة خلال الفترة</div></div>
        </div>
        <div class="grid">
            <div class="panel">
                <h3>آخر الفواتير</h3>
                <table>
                    <thead><tr><th>#</th><th>الرقم</th><th>التاريخ</th><th>المشروع</th><th>المورد</th><th>الإجمالي الأصلي</th><th>الحالة</th></tr></thead>
                    <tbody>
                    @foreach ($recentInvoices as $invoice)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $invoice->number }}</td>
                            <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                            <td>{{ $invoice->project->name ?? '—' }}</td>
                            <td>{{ $invoice->supplier->name ?? '—' }}</td>
                            <td>@money($invoice->total_cost)</td>
                            <td>{{ $invoice->isPaid() ? 'مسددة' : 'غير مسددة' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div>
                <div class="panel" style="margin-bottom:14px">
                    <h3>مطالبات مستقبلية</h3>
                    <table>
                        <thead><tr><th>#</th><th>الفاتورة</th><th>المورد</th><th>الإجمالي الأصلي</th></tr></thead>
                        <tbody>
                        @forelse ($futureClaims as $invoice)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $invoice->number }}</td>
                                <td>{{ $invoice->supplier->name ?? '—' }}</td>
                                <td>@money($invoice->total_cost)</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">لا توجد فواتير غير مسددة</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="panel">
                    <h3>آخر الإيداعات</h3>
                    <table>
                        <thead><tr><th>#</th><th>الرقم</th><th>التاريخ</th><th>المبلغ</th></tr></thead>
                        <tbody>
                        @foreach ($recentDeposits as $deposit)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $deposit->number }}</td>
                                <td>{{ $deposit->deposit_date->format('Y-m-d') }}</td>
                                <td>@money($deposit->amount)</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @include('partials.print-close')
</body>
</html>
