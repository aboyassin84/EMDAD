<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>محضر استلام مرتجع {{ $invoice->number }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html, body { height: auto; margin: 0; }
        body { font-family: Cairo, sans-serif; background: #e6e1d4; }
        .no-print { position: fixed; top: 12px; left: 12px; z-index: 9; display: flex; gap: 8px; flex-wrap: wrap; }
        .no-print button, .no-print a {
            background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px;
            font-weight:800; cursor:pointer; text-decoration:none; display:inline-block; font-family: Cairo, sans-serif; font-size:14px;
        }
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
    <div class="no-print">
        <button type="button" onclick="window.print()">طباعة محضر استلام المرتجع</button>
        <a href="{{ route('invoices.show', $invoice) }}">رجوع للفاتورة</a>
        @if ($invoice->claim)
            <a href="{{ route('claims.documents', $invoice->claim) }}">رفع المحضر بعد التوقيع</a>
        @endif
        @if (session('success'))
            <span style="background:#0f5132;color:#d1e7dd;padding:10px 14px;border-radius:10px;font-weight:800;">{{ session('success') }}</span>
        @endif
    </div>
    @include('invoices.partials.handover-document', ['handoverType' => 'return'])
    @include('partials.print-close')
</body>
</html>
