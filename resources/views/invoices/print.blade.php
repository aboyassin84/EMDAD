<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>فاتورة {{ $invoice->number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; --cream:#f4ead0; --ink:#1a2140; }
        * { box-sizing: border-box; }
        html, body, .sheet, .head, .seal, .meta div, .sum, table th {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; color: var(--ink); background: #e6e1d4; }
        .sheet {
            width: 210mm; margin: 14px auto; background: #fff;
            padding: 14mm 13mm 12mm; position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,.1);
        }
        .sheet::before { content:""; position:absolute; inset:7mm; border:2px solid var(--navy); pointer-events:none; }
        .sheet::after { content:""; position:absolute; inset:8.3mm; border:1px solid var(--gold); pointer-events:none; }
        .mark { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:.05; pointer-events:none; }
        .mark img { width: 340px; }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:12px;
            background:#1a2140; color:#fff; border-radius:16px;
            padding:10px 14px; border-bottom:5px solid #c9a227; position:relative; z-index:1;
        }
        .brand .en { color:#f0d39a; letter-spacing:6px; font-weight:800; font-size:11px; }
        .brand h1 { margin:2px 0 0; font-size:22px; color:#fff; }
        .brand .tag { color:#e6d7a8; font-weight:700; font-size:12px; margin-top:2px; }
        .logo-box {
            width:108px; height:108px; background:#fff; border-radius:18px;
            display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0;
        }
        .logo-box img { max-width:100%; max-height:100%; object-fit:contain; }
        .seal {
            margin:10px auto 8px; width:fit-content; background:#1a2140; color:#f0d39a;
            padding:5px 20px; border-radius:999px; font-weight:800; font-size:13px; position:relative; z-index:1;
        }
        .meta {
            display:grid; grid-template-columns:repeat(4,1fr); gap:8px;
            margin:0 0 10px; position:relative; z-index:1;
        }
        .meta div {
            background:#f4ead0; border:1px solid #e0cf9a; border-radius:12px;
            padding:8px 6px; text-align:center;
        }
        .meta span { display:block; color:#7a6840; font-size:11px; font-weight:800; margin-bottom:3px; }
        .meta strong { font-size:13px; color:#1a2140; word-break:break-word; }
        table.lines { width:100%; border-collapse:collapse; table-layout:fixed; margin:8px 0 10px; position:relative; z-index:1; }
        table.lines th, table.lines td {
            border:1px solid #d9cc9e; padding:6px 4px; text-align:center; font-size:11px;
            word-wrap:break-word;
        }
        table.lines th { background:#1a2140; color:#f0d39a; font-weight:800; }
        table.lines tbody tr:nth-child(even) td { background:#fbf6e8; }
        table.lines .item { text-align:right; padding-right:8px; }
        table.lines .profit { color:#8a6d16; font-weight:800; }
        .sums { display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; position:relative; z-index:1; }
        .sum { border-radius:12px; padding:10px 8px; text-align:center; }
        .sum .k { font-size:11px; font-weight:800; margin-bottom:4px; }
        .sum .v { font-size:16px; font-weight:800; }
        .sum.orig { background:#fffdf6; border:1px solid #ead9a6; }
        .sum.prof { background:#fff8e8; border:1px solid #d4a856; }
        .sum.after { background:#1a2140; color:#fff; border-bottom:4px solid #c9a227; }
        .sum.after .k { color:#f0d39a; }
        .note { margin-top:10px; font-size:12px; color:#5d5640; position:relative; z-index:1; }
        .return-notice {
            margin: 0 0 10px; padding: 8px 10px; position: relative; z-index: 1;
            background: #fff3cd; border: 1px solid #e0cf9a; border-radius: 10px;
            font-size: 12px; font-weight: 700; color: #5c4a1f; line-height: 1.7; text-align: right;
        }
        .return-notice table.return-items { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .return-notice table.return-items th,
        .return-notice table.return-items td { border: 1px solid #e0cf9a; padding: 4px 6px; text-align: center; font-size: 11px; }
        .return-notice table.return-items th { background: #1a2140; color: #f0d39a; }
        .signs { display:flex; justify-content:space-between; margin-top:28px; position:relative; z-index:1; }
        .signs div { width:32%; text-align:center; }
        .signs .line { border-top:2px solid #1a2140; padding-top:6px; font-weight:800; margin-top:32px; font-size:13px; }
        .no-print { position:fixed; top:12px; left:12px; z-index:9; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; cursor:pointer; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff !important; margin:0; }
            body.fit-page { overflow:hidden; }
            .sheet { margin:0; width:210mm; max-width:100%; min-height:0; box-shadow:none; padding:11mm 12mm 10mm; }
            .no-print { display:none !important; }
        }
    </style>
    @include('partials.print-css')
</head>
<body class="{{ $invoice->items->count() <= 12 ? 'fit-page' : '' }}">
    <div class="no-print"><button onclick="window.print()">طباعة الفاتورة</button></div>
    <div class="sheet">
        <div class="mark"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
        <div class="head">
            <div class="brand">
                <div class="en">EMDAD</div>
                <h1>{{ config('app.company_name') }}</h1>
                <div class="tag">{{ config('app.company_tagline') }}</div>
            </div>
            <div class="logo-box">
                <img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد">
            </div>
        </div>

        <div class="seal">فاتورة شراء {{ $invoice->number }}{{ $invoice->hasReturns() ? ' — فيها مرتجع' : '' }}</div>

        <div class="meta">
            <div><span>رقم الفاتورة</span><strong>{{ $invoice->number }}</strong></div>
            <div><span>التاريخ</span><strong>{{ $invoice->invoice_date->format('Y-m-d') }}</strong></div>
            <div><span>المشروع</span><strong>{{ $invoice->project->name ?? '—' }}</strong></div>
            <div><span>الموردون</span><strong>{{ $invoice->suppliersLabel() }}</strong></div>
        </div>

        @php $hasReturns = $invoice->hasReturns(); @endphp
        <table class="lines">
            <colgroup>
                <col style="width:5%">
                <col style="width:{{ $hasReturns ? '14%' : '16%' }}">
                <col style="width:{{ $hasReturns ? '14%' : '16%' }}">
                <col style="width:8%">
                @if ($hasReturns)
                    <col style="width:8%">
                @endif
                <col style="width:11%">
                <col style="width:9%">
                <col style="width:11%">
                <col style="width:{{ $hasReturns ? '10%' : '12%' }}">
                <col style="width:{{ $hasReturns ? '10%' : '12%' }}">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th>المورد</th>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    @if ($hasReturns)
                        <th>المرتجع</th>
                    @endif
                    <th>سعر الشراء</th>
                    <th>نسبة الربح</th>
                    <th>إجمالي الربح</th>
                    <th>الإجمالي الأصلي</th>
                    <th>بعد الربح</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $line)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $line->supplierName() }}</td>
                        <td class="item">{{ $line->item->name ?? '—' }}</td>
                        <td>{{ \App\Support\Money::quantity($line->quantity) }}</td>
                        @if ($hasReturns)
                            <td>{{ $line->returnedQuantity() > 0 ? \App\Support\Money::quantity($line->returnedQuantity()) : '—' }}</td>
                        @endif
                        <td>@money($line->unit_cost)</td>
                        <td>{{ \App\Support\Money::format($line->profit_percent) }}%</td>
                        <td class="profit">@money($line->netLineProfit())</td>
                        <td>@money($line->line_cost)</td>
                        <td>@money($line->line_after_profit)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @include('invoices.partials.return-notice', ['print' => true])

        @if ((float) $invoice->credit_applied > 0)
            <p class="note fw-bold">خصم رصيد مرتجع سابق: @money($invoice->credit_applied) — صافي الفاتورة @money($invoice->total_cost)</p>
        @endif

        <div class="sums">
            <div class="sum orig">
                <div class="k">إجمالي الفاتورة</div>
                <div class="v">@money($invoice->total_cost)</div>
            </div>
            <div class="sum prof">
                <div class="k">قيمة الربح ({{ \App\Support\Money::format($invoice->profit_percent) }}%)</div>
                <div class="v">@money($invoice->total_profit)</div>
            </div>
            <div class="sum after">
                <div class="k">الإجمالي بعد الأرباح</div>
                <div class="v">@money($invoice->total_after_profit)</div>
            </div>
        </div>

        @if ($invoice->notes)
            <p class="note">ملاحظات: {{ $invoice->notes }}</p>
        @endif

        <div class="signs">
            <div><div class="line">المحاسب</div></div>
            <div><div class="line">المورد</div></div>
            <div><div class="line">{{ config('app.company_name') }}</div></div>
        </div>
    </div>
    @include('partials.print-close')
</body>
</html>
