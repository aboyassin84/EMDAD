<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>حركة الخزينة</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; --cream:#f7f1de; }
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #ece7d8; color: var(--navy); }
        .sheet { width: 277mm; margin: 12px auto; background: #fff; padding: 10mm 12mm; box-shadow: 0 10px 30px rgba(0,0,0,.1); }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:14px;
            background: linear-gradient(135deg,#141a32,#2b3a66); color:#fff; border-radius:16px;
            padding:12px 16px; margin-bottom:14px; border-bottom:4px solid var(--gold);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .logo-box { width:96px; height:96px; background:#fff; border-radius:16px; display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0; }
        .head img { max-height:80px; max-width:80px; }
        .brand h1 { margin:0; font-size:22px; }
        .brand .tag { color:#f0d39a; font-weight:700; font-size:12px; }
        .period { background:rgba(255,255,255,.12); border:1px solid rgba(240,211,154,.4); color:#f0d39a; border-radius:999px; padding:4px 12px; font-weight:800; font-size:12px; margin-top:6px; display:inline-block; }
        .kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; margin-bottom:12px; }
        .kpis div { border-radius:12px; padding:8px 10px; text-align:center; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .kpis span { display:block; font-size:11px; font-weight:700; opacity:.9; }
        .kpis strong { font-size:16px; }
        .k1 { background:#151b32; color:#fff; }
        .k2 { background:#1f4a3a; color:#fff; }
        .k3 { background:#5c1d28; color:#fff; }
        .k4 { background:#fff8e8; border:1px solid #ead9a6; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cfc19a; padding:6px 5px; text-align:center; font-size:11px; }
        th { background:var(--navy); color:#f0d39a; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        tbody tr:nth-child(even) td { background:#fbf8ef; }
        .in { color:#1f4a3a; font-weight:800; }
        .out { color:#8a3142; font-weight:800; }
        .open td, tfoot td { background:#fff8e8 !important; font-weight:800; }
        .desc { text-align:right; }
        .signs { display:flex; justify-content:space-between; margin-top:28px; }
        .signs div { width:32%; text-align:center; border-top:1px solid #1a2140; padding-top:6px; font-weight:800; font-size:12px; }
        .note { margin-top:10px; font-size:11px; color:#5c5133; }
        .no-print { position:fixed; top:12px; left:12px; }
        .no-print button { background:var(--navy); color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; }
        @page { size: A4 landscape; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff; margin:0; }
            .sheet { margin:0; width:297mm; max-width:100%; min-height:0; box-shadow:none; padding:8mm 10mm; }
            .no-print { display:none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة الحركة</button></div>
    <div class="sheet">
        <div class="head">
            <div class="brand">
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
                <div class="period">حركة الخزينة — {{ $from }} → {{ $to }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد"></div>
        </div>
        <div class="kpis">
            <div class="k4"><span>رصيد أول المدة</span><strong>@money($opening)</strong></div>
            <div class="k2"><span>إجمالي الوارد</span><strong>@money($inTotal)</strong></div>
            <div class="k3"><span>إجمالي الصادر</span><strong>@money($outTotal)</strong></div>
            <div class="k1"><span>رصيد آخر المدة</span><strong>@money($closing)</strong></div>
        </div>
        <table>
            <thead>
                <tr>
                    <th style="width:4%">#</th>
                    <th style="width:10%">التاريخ</th>
                    <th style="width:7%">النوع</th>
                    <th style="width:8%">المصدر</th>
                    <th style="width:12%">الرقم</th>
                    <th style="width:14%">المشروع</th>
                    <th>البيان</th>
                    <th style="width:11%">وارد</th>
                    <th style="width:11%">صادر</th>
                    <th style="width:12%">الرصيد</th>
                </tr>
            </thead>
            <tbody>
                <tr class="open">
                    <td>—</td>
                    <td>{{ $from }}</td>
                    <td>افتتاح</td>
                    <td>رصيد</td>
                    <td>—</td>
                    <td>—</td>
                    <td class="desc">رصيد أول المدة</td>
                    <td>—</td>
                    <td>—</td>
                    <td>@money($opening)</td>
                </tr>
                @forelse ($movements as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->date->format('Y-m-d') }}</td>
                        <td>{{ $row->type_label }}</td>
                        <td>{{ $row->source }}</td>
                        <td>{{ $row->number }}</td>
                        <td>{{ $row->project ?? '—' }}</td>
                        <td class="desc">{{ $row->description }}</td>
                        <td class="in">{{ $row->in > 0 ? \App\Support\Money::format($row->in) : '—' }}</td>
                        <td class="out">{{ $row->out > 0 ? \App\Support\Money::format($row->out) : '—' }}</td>
                        <td>@money($row->balance)</td>
                    </tr>
                @empty
                    <tr><td colspan="10">لا توجد حركة خلال الفترة المحددة</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7">الإجمالي / رصيد آخر المدة</td>
                    <td>@money($inTotal)</td>
                    <td>@money($outTotal)</td>
                    <td>@money($closing)</td>
                </tr>
            </tfoot>
        </table>
        <div class="note">الرصيد الحالي في الخزينة @money($balance) — الخزينة تستقبل مطالبات التمويل والإيداع المباشر فقط. تحويلات الموردين لا تمر على الخزينة.</div>
        <div class="signs">
            <div>المحاسب</div>
            <div>أمين الخزينة</div>
            <div>الاعتماد</div>
        </div>
    </div>
    @include('partials.print-close')
</body>
</html>
