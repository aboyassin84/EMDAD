<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>محضر تسليم واستلام {{ $invoice->number }}{{ isset($handover) ? ' / دفعة '.$handover->sequence : '' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #e6e1d4; }
        .no-print { position: fixed; top: 12px; left: 12px; z-index: 9; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; cursor:pointer; }
        .block { page-break-after: always; break-after: page; }
        .block:last-child { page-break-after: auto; break-after: auto; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { background:#fff !important; margin:0; }
            .no-print { display:none !important; }
        }
    </style>
    @include('invoices.partials.handover-styles')
    @include('partials.print-css')
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة محضر التسليم والاستلام</button></div>
    @include('invoices.partials.handover-document')
    @include('partials.print-close')
</body>
</html>
