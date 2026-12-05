<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل المصروفات</title>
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
        .kpis { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:12px; }
        .kpis div { border-radius:12px; padding:10px; text-align:center; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .kpis span { display:block; font-size:11px; font-weight:700; }
        .kpis strong { font-size:18px; }
        .k1 { background:#1a2140; color:#fff; }
        .k2 { background:#5c1d28; color:#fff; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cfc19a; padding:6px 5px; text-align:center; font-size:12px; }
        th { background:var(--navy); color:#f0d39a; }
        tbody tr:nth-child(even) td { background:#fbf8ef; }
        tfoot td { background:#fff8e8; font-weight:800; }
        .signs { display:flex; justify-content:space-between; margin-top:28px; }
        .signs div { width:32%; text-align:center; border-top:1px solid #1a2140; padding-top:6px; font-weight:800; font-size:12px; }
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
    <div class="no-print"><button onclick="window.print()">طباعة السجل</button></div>
    <div class="sheet">
        <div class="head">
            <div class="brand">
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
                <div class="period">سجل المصروفات العامة — {{ $from }} → {{ $to }}</div>
            </div>
            <div class="logo-box"><img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد"></div>
        </div>
        <div class="kpis">
            <div class="k1"><span>إجمالي الفترة</span><strong>@money($periodTotal)</strong></div>
            <div class="k2"><span>المصروف من الخزينة خلال الفترة</span><strong>@money($periodPaid)</strong></div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>الرقم</th>
                    <th>التاريخ</th>
                    <th>البيان</th>
                    <th>المبلغ</th>
                    <th>اسم المستفيد</th>
                    <th>المصرف</th>
                    <th>رقم الحساب</th>
                    <th>الحالة</th>
                    <th>ملاحظات</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($expenses as $expense)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $expense->number }}</td>
                        <td>{{ $expense->expense_date->format('Y-m-d') }}</td>
                        <td>{{ $expense->title }}</td>
                        <td>@money($expense->amount)</td>
                        <td>{{ $expense->beneficiary_name ?: '—' }}</td>
                        <td>{{ $expense->bank_name ?: '—' }}</td>
                        <td>{{ $expense->account_number ?: '—' }}</td>
                        <td>{{ $expense->isPaid() ? 'مصروف من الخزينة' : 'غير مصروف' }}</td>
                        <td>{{ $expense->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">لا توجد مصروفات خلال الفترة المحددة</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">الإجمالي</td>
                    <td>@money($periodTotal)</td>
                    <td colspan="5">منها مصروف @money($periodPaid)</td>
                </tr>
            </tfoot>
        </table>
        <div class="note">تقرير صادر من منظومة إمداد — الفترة من أول الشهر السابق حتى اليوم ما لم تُغيَّر يدوياً.</div>
        <div class="signs">
            <div>المحاسب</div>
            <div>أمين الخزينة</div>
            <div>{{ config('app.company_name') }}</div>
        </div>
    </div>
    @include('partials.print-close')
</body>
</html>
