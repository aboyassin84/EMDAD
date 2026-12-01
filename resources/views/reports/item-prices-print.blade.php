<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل أسعار شراء الأصناف</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; }
        body { font-family: Cairo, sans-serif; margin: 0; background: #ece7d8; color: var(--navy); }
        .sheet { width: 297mm; margin: 16px auto; background: #fff; padding: 14mm; box-shadow: 0 10px 30px rgba(0,0,0,.1); }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 4px solid var(--gold); padding-bottom: 12px; }
        .head img { height: 110px; width: auto; object-fit: contain; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #d9cc9e; padding: 8px; text-align: center; font-size: 13px; }
        th { background: var(--navy); color: #f0d39a; }
        .no-print { position: fixed; top: 12px; left: 12px; }
        .no-print button { background: var(--navy); color: #f0d39a; border: 0; padding: 10px 18px; border-radius: 10px; font-weight: 800; }
        @page { size: A4 landscape; margin: 0; }
        @media print {
            html, body { height:auto !important; background:#fff; margin:0; }
            .sheet { margin:0; box-shadow:none; width:297mm; max-width:100%; min-height:0; padding:10mm 12mm; }
            .no-print { display:none !important; }
        }
    </style>
    @include('partials.print-css')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                <h2 style="margin:0">{{ config('app.company_name') }}</h2>
                <div>سجل أسعار شراء الأصناف</div>
                <div>{{ $from }} → {{ $to }}</div>
            </div>
            <img src="{{ asset('img/emdad-logo.png') }}" alt="">
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th><th>الصنف</th><th>التاريخ</th><th>الفاتورة</th><th>المورد</th><th>المشروع</th><th>الكمية</th><th>السعر الأصلي</th><th>نسبة الربح</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->item->name ?? '—' }}</td>
                        <td>{{ optional($row->invoice?->invoice_date)->format('Y-m-d') }}</td>
                        <td>{{ $row->invoice->number ?? '—' }}</td>
                        <td>{{ $row->invoice->supplier->name ?? '—' }}</td>
                        <td>{{ $row->invoice->project->name ?? '—' }}</td>
                        <td>@money($row->quantity)</td>
                        <td>@money($row->unit_cost)</td>
                        <td>@money($row->profit_percent)%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.print-close')
</body>
</html>
