<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير تفصيلي {{ $selectedProjects->pluck('name')->join('، ') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; }
        * { box-sizing: border-box; }
        html, body, .sheet, .head, .sum, table th, .kicker {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body { margin: 0; background: #e6e1d4; }
        body { font-family: Cairo, sans-serif; color: #1a2140; }
        .no-print { position: fixed; top: 12px; left: 12px; z-index: 9; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; cursor:pointer; }
        .sheet {
            width: 210mm; min-height: 297mm; margin: 0 auto; background: #fff;
            padding: 12mm 12mm 14mm; position: relative;
        }
        .head {
            display:flex; justify-content:space-between; align-items:center; gap:12px;
            background:#1a2140; color:#fff; border-radius:16px;
            padding:10px 14px; border-bottom:5px solid #c9a227;
        }
        .brand .en { color:#f0d39a; letter-spacing:6px; font-weight:800; font-size:11px; }
        .brand h1 { margin:2px 0 0; font-size:20px; }
        .brand .tag { color:#e6d7a8; font-weight:700; font-size:12px; }
        .logo-box {
            width:88px; height:88px; background:#fff; border-radius:16px;
            display:flex; align-items:center; justify-content:center; padding:6px; flex-shrink:0;
        }
        .logo-box img { max-width:100%; max-height:100%; object-fit:contain; }
        .seal {
            margin:10px auto 8px; width:fit-content; background:#1a2140; color:#f0d39a;
            padding:5px 18px; border-radius:999px; font-weight:800; font-size:13px;
        }
        .sums { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; }
        .sum { border-radius:12px; padding:10px 8px; text-align:center; }
        .sum .k { font-size:11px; font-weight:800; margin-bottom:4px; }
        .sum .v { font-size:15px; font-weight:800; }
        .sum.orig { background:#fffdf6; border:1px solid #ead9a6; }
        .sum.prof { background:#fff8e8; border:1px solid #d4a856; }
        .sum.after { background:#1a2140; color:#fff; border-bottom:4px solid #c9a227; }
        .sum.after .k { color:#f0d39a; }
        .kicker {
            background:#1a2140; color:#f0d39a; font-weight:800; font-size:12px;
            padding:5px 10px; border-radius:8px; margin:10px 0 6px;
        }
        table.lines { width:100%; border-collapse:collapse; margin:6px 0 8px; }
        table.lines th, table.lines td {
            border:1px solid #d9cc9e; padding:6px 4px; text-align:center; font-size:11px;
        }
        table.lines th { background:#1a2140; color:#f0d39a; font-weight:800; }
        table.lines .profit { color:#8a6d16; font-weight:800; }
        .empty { font-size:12px; color:#7a6840; margin:4px 0 8px; text-align:center; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { background:#fff !important; margin:0; }
            .sheet { margin:0; box-shadow:none; }
            .no-print { display:none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة التقرير التفصيلي</button></div>

    <div class="sheet">
        @include('reports.partials.project-report-body', [
            'print' => true,
            'title' => 'تقرير تفصيلي — '.$selectedProjects->pluck('name')->join(' — '),
        ])
    </div>
</body>
</html>
