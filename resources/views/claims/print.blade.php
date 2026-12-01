<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مطالبة مالية {{ $claim->number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; --cream:#f4ead0; --ink:#1a2140; }
        * { box-sizing: border-box; }
        html, body, .sheet, .head, .seal, .meta div, .amount, table th, .chip {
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
        .mark { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:.06; pointer-events:none; }
        .mark img { width: 380px; }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:12px;
            background: #1a2140; color:#fff; border-radius: 16px;
            padding: 10px 14px; border-bottom: 5px solid #c9a227; position: relative; z-index: 1;
        }
        .brand .en { color:#f0d39a; letter-spacing:6px; font-weight:800; font-size:11px; }
        .brand h1 { margin: 2px 0 0; font-size: 22px; color:#fff; }
        .brand .tag { color:#e6d7a8; font-weight:700; font-size:12px; margin-top:2px; }
        .logo-box {
            width: 108px; height: 108px; background:#fff; border-radius:18px;
            display:flex; align-items:center; justify-content:center; padding:8px; flex-shrink:0;
        }
        .logo-box img { max-width:100%; max-height:100%; }
        .seal {
            margin: 10px auto 8px; width: fit-content; background:#1a2140; color:#f0d39a;
            padding: 5px 20px; border-radius: 999px; font-weight:800; font-size:13px; position:relative; z-index:1;
        }
        .meta {
            display:grid; grid-template-columns:repeat(4, 1fr); gap:8px;
            margin: 0 0 10px; position:relative; z-index:1;
        }
        .meta div {
            background:#f4ead0; border:1px solid #e0cf9a; border-radius:12px;
            padding:7px 6px; text-align:center;
        }
        .meta span { display:block; color:#7a6840; font-size:11px; font-weight:800; margin-bottom:2px; }
        .meta strong { font-size:13px; color:#1a2140; }
        .letter { position:relative; z-index:1; line-height:1.55; font-size:13px; text-align:right; }
        .letter h3 { margin:0 0 2px; font-size:15px; color:#1a2140; }
        .letter strong { color:#8a6d16; }
        table.lines { width:100%; border-collapse:collapse; margin:8px 0 2px; position:relative; z-index:1; }
        table.lines th, table.lines td { border:1px solid #d9cc9e; padding:5px 4px; text-align:center; font-size:11px; }
        table.lines th { background:#1a2140; color:#f0d39a; }
        table.lines tbody tr:nth-child(even) td { background:#fbf6e8; }
        table.lines tfoot td { background:#fff8e8; font-weight:800; }
        table.lines .profit { color:#8a6d16; font-weight:800; }
        .amount {
            margin-top: 10px; background:#1a2140; color:#fff; border-radius:14px;
            padding: 10px 12px 8px; text-align:center; border-bottom:5px solid #c9a227;
            position:relative; z-index:1;
        }
        .amount .k { color:#f0d39a; font-weight:800; font-size:12px; }
        .amount .v { font-size:26px; font-weight:800; margin: 2px 0 4px; color:#fff; letter-spacing:.5px; }
        .amount .ask { font-size:12px; color:#f3e6c0; font-weight:700; }
        .chips { display:flex; justify-content:center; gap:8px; flex-wrap:wrap; margin-top:8px; position:relative; z-index:1; }
        .chip {
            background:#f4ead0; border:1px solid #e0cf9a; border-radius:999px;
            padding:4px 12px; font-weight:800; font-size:12px;
        }
        .signs { display:flex; justify-content:space-between; margin-top:22px; position:relative; z-index:1; }
        .signs div { width:38%; text-align:center; }
        .signs .line { border-top:2px solid #1a2140; padding-top:6px; font-weight:800; margin-top:28px; font-size:13px; }
        .note { margin-top:8px; font-size:11px; color:#6b5b32; line-height:1.55; position:relative; z-index:1; }
        .no-print { position:fixed; top:12px; left:12px; z-index:9; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; cursor:pointer; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff !important; margin:0; }
            body.fit-page { overflow: hidden; }
            .sheet { margin:0; width:210mm; max-width:100%; min-height:0; box-shadow:none; padding:11mm 12mm 10mm; }
            .no-print { display:none !important; }
            .head, .seal, .meta div, .amount, table.lines th, .chip, table.lines tbody tr:nth-child(even) td {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
        }
    </style>
    @include('partials.print-css')
</head>
<body class="{{ (($claim->isInvoices() && $claim->invoices->count() <= 6) || ($claim->isExpenses() && $claim->expenses->count() <= 6) || $claim->isFunding()) ? 'fit-page' : '' }}">
    <div class="no-print"><button onclick="window.print()">طباعة المطالبة</button></div>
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

        <div class="seal">مطالبة {{ $claim->typeLabel() }} رسمية</div>

        <div class="meta">
            <div><span>رقم المطالبة</span><strong>{{ $claim->number }}</strong></div>
            <div><span>تاريخ المطالبة</span><strong>{{ $claim->claim_date->format('Y-m-d') }}</strong></div>
            <div><span>النوع</span><strong>{{ $claim->typeLabel() }}</strong></div>
            <div><span>الحالة</span><strong>{{ $claim->isSettled() ? 'مستلمة' : 'صادرة' }}</strong></div>
        </div>

        <div class="letter">
            <h3>السادة / الإدارة المالية </h3>
            <div>تحية طيبة وبعد،</div>
            <div>
                @if ($claim->isFunding())
                    نتقدم إليكم بهذه <strong>مطالبة التمويل</strong> لإيداع مبلغ في خزينة الشركة قبل تنفيذ المشتريات.
                @elseif ($claim->isExpenses())
                    نتقدم إليكم بهذه <strong>مطالبة المصروفات العامة</strong> المبينة في الجدول أدناه.
                @else
                    نتقدم إليكم بهذه <strong>المطالبة المالية</strong> عن فواتير المشتريات المبينة أدناه،
                    والمحتسبة بالقيمة الأصلية (تكلفة الشراء) دون إضافة الأرباح.
                @endif
            </div>
        </div>

        @if ($claim->isExpenses())
            <table class="lines">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>رقم المصروف</th>
                        <th>التاريخ</th>
                        <th>البيان</th>
                        <th>المبلغ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($claim->expenses as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $row->expense->number ?? '—' }}</td>
                            <td>{{ optional($row->expense?->expense_date)->format('Y-m-d') }}</td>
                            <td>{{ $row->expense->title ?? '—' }}</td>
                            <td>@money($row->frozen_amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif (! $claim->isFunding())
            <table class="lines">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>رقم الفاتورة</th>
                        <th>التاريخ</th>
                        <th>المشروع</th>
                        <th>المورد</th>
                        <th>الإجمالي الأصلي</th>
                        <th>ربح الفاتورة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($claim->invoices as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $row->invoice->number ?? '—' }}</td>
                            <td>{{ optional($row->invoice?->invoice_date)->format('Y-m-d') }}</td>
                            <td>{{ $row->invoice->project->name ?? '—' }}</td>
                            <td>{{ $row->invoice->supplier->name ?? '—' }}</td>
                            <td>@money($row->frozen_total_cost)</td>
                            <td class="profit">@money($row->frozen_total_profit)</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">إجمالي فواتير المطالبة ({{ $claim->invoices->count() }})</td>
                        <td>@money($claim->total_cost)</td>
                        <td class="profit">@money($claim->total_profit)</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <div class="amount">
            <div class="k">قيمة المطالبة</div>
            <div class="v">@money($claim->total_cost)</div>
            <div class="ask">يُطلب سداد هذا المبلغ لصالح {{ config('app.company_name') }}</div>
        </div>

        <div class="chips">
            @if ($claim->isExpenses())
                <span class="chip">عدد المصروفات: {{ $claim->expenses->count() }}</span>
            @elseif (! $claim->isFunding())
                <span class="chip">عدد الفواتير: {{ $claim->invoices->count() }}</span>
                <span class="chip">إجمالي الأرباح: @money($claim->total_profit)</span>
            @endif
            @if ($claim->notes)
                <span class="chip">{{ $claim->notes }}</span>
            @endif
        </div>

        <div class="signs">
            <div><div class="line">المحاسب</div></div>
            <div><div class="line">{{ config('app.company_name') }}</div></div>
        </div>

        <p class="note">
            @if ($claim->isFunding())
                مطالبة تمويل صادرة من منظومة إمداد. المبلغ المستلم فعلياً يُضاف إلى الخزينة بعد تأكيد الاستلام حتى لو اختلف عن القيمة المطالب بها.
            @elseif ($claim->isExpenses())
                مطالبة مصروفات عامة صادرة من منظومة إمداد.
            @else
                مطالبة صادرة من منظومة إمداد. القيمة المستحقة هي الإجمالي الأصلي، وربح كل فاتورة وإجمالي الأرباح ظاهران للعلم ولا يُطالب بهما.
            @endif
        </p>
    </div>
    @include('partials.print-close')
</body>
</html>
