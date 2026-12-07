<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير {{ $selectedProjects->pluck('name')->join('، ') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --navy:#1a2140; --gold:#c9a227; --cream:#f4ead0; --ink:#1a2140; }
        * { box-sizing: border-box; }
        html, body, .sheet, .head, .sum, table th, .kicker, .photo-title {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        html, body { margin: 0; background: #e6e1d4; }
        body { font-family: Cairo, sans-serif; color: var(--ink); }
        .no-print { position: fixed; top: 12px; left: 12px; z-index: 9; }
        .no-print button { background:#1a2140; color:#f0d39a; border:0; padding:10px 18px; border-radius:10px; font-weight:800; cursor:pointer; }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 8px;
            background: #fff;
            padding: 12mm 12mm 14mm;
            position: relative;
            page-break-after: always;
            break-after: page;
        }
        .sheet.report-page { page-break-inside: auto; break-inside: auto; }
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
        .letter { position:relative; z-index:1; line-height:1.55; font-size:13px; text-align:right; }
        .letter h3 { margin:0 0 2px; font-size:15px; }
        .amount {
            margin-top: 10px; background:#1a2140; color:#fff; border-radius:14px;
            padding: 10px 12px 8px; text-align:center; border-bottom:5px solid #c9a227;
        }
        .amount .k { color:#f0d39a; font-weight:800; font-size:12px; }
        .amount .v { font-size:26px; font-weight:800; margin: 2px 0 4px; }
        .amount .ask { font-size:12px; color:#f3e6c0; font-weight:700; }
        .chips { display:flex; justify-content:center; gap:8px; flex-wrap:wrap; margin-top:8px; }
        .chip { background:#f4ead0; border:1px solid #e0cf9a; border-radius:999px; padding:4px 12px; font-weight:800; font-size:12px; }
        .mark { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; opacity:.06; pointer-events:none; }
        .mark img { width: 380px; }
        .meta { display:grid; grid-template-columns:repeat(4,1fr); gap:6px; margin:8px 0; }
        .meta div { background:#f4ead0; border:1px solid #e0cf9a; border-radius:10px; padding:6px; text-align:center; }
        .meta span { display:block; color:#7a6840; font-size:10px; font-weight:800; }
        .meta strong { font-size:12px; }
        .photo-page {
            height: 297mm;
            max-height: 297mm;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:flex-start;
            text-align:center;
            gap:10px;
            overflow: hidden;
        }
        .photo-title {
            background:#1a2140; color:#f0d39a; font-weight:800; font-size:16px;
            padding:8px 22px; border-radius:999px; margin-top:4mm;
        }
        .photo-page figure {
            margin:0; width:100%; flex:1; display:flex; align-items:center; justify-content:center; min-height:0;
        }
        .photo-page img,
        .photo-page canvas {
            max-width: 186mm;
            max-height: 230mm;
            width: auto;
            height: auto;
            object-fit: contain;
            page-break-inside: avoid;
        }
        .file { font-size:14px; font-weight:800; margin-top:20mm; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            html, body { background:#fff !important; margin:0; }
            .sheet { margin:0; box-shadow:none; width:210mm; }
            .no-print { display:none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">طباعة التقرير</button></div>

    <div class="sheet report-page">
        @include('reports.partials.project-report-body', [
            'print' => true,
            'title' => 'تقرير '.$selectedProjects->pluck('name')->join(' — '),
        ])
    </div>

    @if (! $multiProject)
        @php $shownAdmin = []; @endphp
        @foreach ($invoices as $invoice)
            @php
                $claim = $invoice->claim;
                $claimFiles = $claim?->attachments ?? collect();
                $allFiles = $invoice->attachments->concat($claimFiles);
                $originalClaim = $claimFiles->where('kind', 'original_claim');
                $signed = $claimFiles->where('kind', 'signed_handover')
                    ->concat($invoice->attachments->where('kind', 'signed_handover'));
                $signedReturns = $claimFiles->where('kind', 'signed_return_handover')
                    ->concat($invoice->attachments->where('kind', 'signed_return_handover'));
                $adminRequests = $invoice->project?->attachments?->where('kind', 'admin_request') ?? collect();
                $supplierIds = $invoice->items->pluck('supplier_id')->filter()->unique();
                $projectId = $invoice->project_id;
            @endphp

            @if ($claim)
                <div class="sheet">
                    @include('claims.partials.document', ['claim' => $claim])
                </div>
            @endif

            @foreach ($originalClaim as $attachment)
                @include('reports.partials.photo-page', ['title' => 'المطالبة الأصلية — '.$claim->number, 'attachment' => $attachment])
            @endforeach

            @foreach ($signed as $attachment)
                @include('reports.partials.photo-page', ['title' => 'محضر الاستلام والتسليم بعد التوقيع', 'attachment' => $attachment])
            @endforeach

            @foreach ($signedReturns as $attachment)
                @include('reports.partials.photo-page', ['title' => 'محضر استلام المرتجع بعد التوقيع', 'attachment' => $attachment])
            @endforeach

            @if (! isset($shownAdmin[$projectId]))
                @php $shownAdmin[$projectId] = true; @endphp
                @foreach ($adminRequests as $attachment)
                    @include('reports.partials.photo-page', ['title' => 'طلب الإدارة الأصلي — '.($invoice->project->name ?? ''), 'attachment' => $attachment])
                @endforeach
            @endif

            @foreach ($invoice->attachments->whereNull('supplier_id') as $attachment)
                @include('reports.partials.photo-page', ['title' => 'فاتورة المنظومة '.$invoice->number, 'attachment' => $attachment])
            @endforeach

            @foreach ($supplierIds as $supplierId)
                @php
                    $name = $invoice->items->firstWhere('supplier_id', $supplierId)?->supplierName()
                        ?? $allFiles->firstWhere('supplier_id', $supplierId)?->supplier?->name
                        ?? 'مورد';
                @endphp
                @foreach ($allFiles->where('supplier_id', $supplierId)->where('kind', 'invoice_copy') as $attachment)
                    @include('reports.partials.photo-page', ['title' => 'فاتورة المورد الأصلية — '.$name, 'attachment' => $attachment])
                @endforeach
                @foreach ($allFiles->where('supplier_id', $supplierId)->where('kind', 'transfer') as $attachment)
                    @include('reports.partials.photo-page', ['title' => 'التحويل البنكي — '.$name, 'attachment' => $attachment])
                @endforeach
            @endforeach
        @endforeach
    @endif

    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
    window.emdadPrintReady = (function () {
        if (typeof pdfjsLib === 'undefined') {
            return Promise.resolve();
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        function makeSheet(title, pageNo, pages) {
            var sheet = document.createElement('div');
            sheet.className = 'sheet photo-page';
            var heading = document.createElement('div');
            heading.className = 'photo-title';
            heading.textContent = pages > 1 ? (title + ' — صفحة ' + pageNo) : title;
            var figure = document.createElement('figure');
            sheet.appendChild(heading);
            sheet.appendChild(figure);
            return { sheet: sheet, figure: figure };
        }

        function renderHost(host) {
            var src = host.getAttribute('data-pdf-src');
            var title = host.getAttribute('data-pdf-title') || '';
            return pdfjsLib.getDocument({ url: src, withCredentials: true }).promise.then(function (doc) {
                var chain = Promise.resolve();
                for (var n = 1; n <= doc.numPages; n++) {
                    (function (pageNo) {
                        chain = chain.then(function () {
                            return doc.getPage(pageNo).then(function (page) {
                                var viewport = page.getViewport({ scale: 2 });
                                var canvas = document.createElement('canvas');
                                canvas.width = viewport.width;
                                canvas.height = viewport.height;
                                var parts = makeSheet(title, pageNo, doc.numPages);
                                parts.figure.appendChild(canvas);
                                host.parentNode.insertBefore(parts.sheet, host);
                                return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
                            });
                        });
                    })(n);
                }
                return chain.then(function () { host.remove(); });
            }).catch(function () {
                var sheet = document.createElement('div');
                sheet.className = 'sheet photo-page';
                var heading = document.createElement('div');
                heading.className = 'photo-title';
                heading.textContent = title;
                var frame = document.createElement('iframe');
                frame.className = 'doc';
                frame.src = src;
                frame.style.cssText = 'width:100%;height:240mm;border:0;background:#fff;';
                sheet.appendChild(heading);
                sheet.appendChild(frame);
                host.parentNode.insertBefore(sheet, host);
                host.remove();
            });
        }

        var hosts = Array.prototype.slice.call(document.querySelectorAll('.pdf-host[data-pdf-src]'));
        var jobs = hosts.map(renderHost);
        return jobs.length ? Promise.all(jobs) : Promise.resolve();
    })();
    </script>
    @include('partials.print-close')
</body>
</html>
