<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير أرصدة الأصناف</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; --cream:#f7f1de; }
        * { box-sizing: border-box; }
        body { font-family: Cairo, sans-serif; margin: 0; background: #ece7d8; color: var(--navy); }
        .sheet {
            width: 210mm; margin: 16px auto; background: #fff;
            padding: 12mm 14mm; position: relative;
            box-shadow: 0 12px 36px rgba(0,0,0,.1);
        }
        .sheet::before { content:""; position:absolute; inset:7mm; border:1px solid #ead9a6; pointer-events:none; }
        .sheet::after { content:""; position:absolute; inset:9mm; border:2px solid var(--navy); pointer-events:none; }
        .watermark { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:.05; pointer-events:none; }
        .watermark img { width: 380px; }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:14px;
            border-bottom:4px solid var(--gold); padding-bottom:12px; position:relative; z-index:1;
        }
        .brand h1 { margin:0; font-size:26px; }
        .brand .en { letter-spacing:5px; font-weight:800; color:var(--gold); font-size:13px; }
        .brand .tag { color:#5c5133; font-weight:700; font-size:12px; }
        .logo-box {
            width:110px; height:110px; background:#fff; border:1px solid #ead9a6; border-radius:18px;
            display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0;
        }
        .logo-box img { max-width:100%; max-height:100%; }
        .seal { margin:14px auto 10px; width:fit-content; background:var(--navy); color:#f0d39a; padding:7px 24px; border-radius:999px; font-weight:800; position:relative; z-index:1; }
        .letter { position:relative; z-index:1; line-height:1.85; font-size:14.5px; }
        .kpis { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin:14px 0; position:relative; z-index:1; }
        .kpis div { background:var(--cream); border:1px solid #ead9a6; border-radius:12px; padding:10px; text-align:center; }
        .kpis span { display:block; font-size:12px; color:#6b5b32; font-weight:700; }
        .kpis strong { font-size:17px; }
        .project-chip { display:inline-block; background:#1a2140; color:#f0d39a; border-radius:999px; padding:3px 10px; font-size:12px; font-weight:800; }
        table { width:100%; border-collapse:collapse; position:relative; z-index:1; }
        th, td { border:1px solid #d9cc9e; padding:7px 5px; text-align:center; font-size:12px; }
        th { background:var(--navy); color:#f0d39a; }
        tbody tr:nth-child(even) td { background:#fbf8ef; }
        .tot td { background:#fff8e8; font-weight:800; }
        .hero {
            margin-top:12px; background:linear-gradient(135deg,#141a32,#2b3a66); color:#fff;
            border-radius:14px; padding:12px 16px; border-bottom:4px solid var(--gold); position:relative; z-index:1;
            display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;
        }
        .hero .k { color:#f0d39a; font-size:12px; font-weight:700; }
        .hero .v { font-size:22px; font-weight:800; }
        .signs { display:flex; justify-content:space-between; margin-top:36px; position:relative; z-index:1; }
        .signs div { width:38%; text-align:center; border-top:1px solid #1a2140; padding-top:6px; font-weight:800; }
        .note { margin-top:12px; font-size:11.5px; color:#5c5133; position:relative; z-index:1; }
        .no-print { position:fixed; top:12px; left:12px; }
        .no-print button { background:var(--navy); color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff; margin:0; }
            .sheet { margin:0; box-shadow:none; width:210mm; max-width:100%; min-height:0; padding:11mm 12mm; }
            .no-print { display:none !important; }
        }
    </style>
    @include('partials.print-css')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة</button></div>
    <div class="sheet">
        <div class="watermark"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
        <div class="head">
            <div class="brand">
                <div class="en">EMDAD</div>
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد"></div>
        </div>
        <div class="seal">تقرير أرصدة الأصناف</div>
        <div class="kpis">
            <div><span>عدد الأصناف</span><strong>{{ $rows->count() }}</strong></div>
            <div><span>الإجمالي الأصلي</span><strong>@money($totals['cost'])</strong></div>
            <div><span>إجمالي الأرباح</span><strong>@money($totals['profit'])</strong></div>
        </div>
        <div class="letter">
            <strong>السادة / الإدارة المالية </strong>
            <div>تحية طيبة وبعد،</div>
            <div>
                نرفع إليكم هذا التقرير بأرصدة الأصناف المتبقية (فواتير بلا محضر استلام أو كميات مرتجعة)
                @if ($selectedProjects->isNotEmpty())
                    الخاصة بمشروع <span class="project-chip">{{ $selectedProjects->pluck('name')->join(' — ') }}</span>
                @else
                    لـ<strong>جميع المشاريع</strong>
                @endif
                عن الفترة من <strong>{{ $from }}</strong> إلى <strong>{{ $to }}</strong>.
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الصنف</th>
                    <th>الحالة</th>
                    <th>الكمية</th>
                    <th>الإجمالي الأصلي</th>
                    <th>إجمالي الربح</th>
                    <th>بعد الربح</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->item->name ?? '—' }}</td>
                        <td>{{ $row->status }}</td>
                        <td>@money($row->qty_sum)</td>
                        <td>@money($row->cost_sum)</td>
                        <td>@money($row->profit_sum)</td>
                        <td>@money($row->after_sum)</td>
                    </tr>
                @endforeach
                <tr class="tot">
                    <td colspan="3">الإجمالي</td>
                    <td>@money($totals['qty'])</td>
                    <td>@money($totals['cost'])</td>
                    <td>@money($totals['profit'])</td>
                    <td>@money($totals['after'])</td>
                </tr>
            </tbody>
        </table>
        <div class="hero">
            <div><div class="k">إجمالي الكميات</div><div class="v">@money($totals['qty'])</div></div>
            <div><div class="k">الإجمالي الأصلي</div><div class="v">@money($totals['cost'])</div></div>
            <div><div class="k">إجمالي الأرباح</div><div class="v">@money($totals['profit'])</div></div>
        </div>
        <div class="signs">
            <div>المحاسب</div>
            <div>{{ config('app.company_name') }}</div>
        </div>
        <p class="note">تقرير صادر من منظومة إمداد — المشروع ظاهر أعلاه والقيم محسوبة من فواتير الشراء خلال الفترة المحددة.</p>
    </div>
    @include('partials.print-close')
</body>
</html>
