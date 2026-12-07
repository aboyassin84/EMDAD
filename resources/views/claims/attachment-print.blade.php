<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>طباعة {{ $attachment->original_name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Cairo, sans-serif; background: #e6e1d4; color: #1a2140; }
        .no-print { position: fixed; top: 12px; left: 12px; z-index: 9; display: flex; gap: 8px; }
        .no-print button, .no-print a {
            background: #1a2140; color: #f0d39a; border: 0; padding: 10px 18px;
            border-radius: 10px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-block;
        }
        .sheet { min-height: 100vh; padding: 28px; }
        .meta { margin-bottom: 16px; font-weight: 800; }
        .meta span { color: #6b5b32; font-weight: 700; margin-left: 8px; }
        img.doc { max-width: 100%; height: auto; display: block; margin: 0 auto; background: #fff; }
        iframe.doc { width: 100%; min-height: 90vh; border: 0; background: #fff; }
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { padding: 0; min-height: auto; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">طباعة</button>
        <a href="{{ route('claims.documents', $claim) }}">رجوع للمستندات</a>
    </div>
    <div class="sheet">
        <div class="meta">
            <span>{{ $claim->number }}</span>
            {{ $attachment->kindLabel() }} — {{ $attachment->original_name }}
        </div>
        @php $fileUrl = route('claims.attachments.file', [$claim, $attachment]); @endphp
        @if ($attachment->isImage())
            <img class="doc" src="{{ $fileUrl }}" alt="{{ $attachment->original_name }}" onload="window.print()">
        @elseif (str_contains((string) $attachment->mime_type, 'pdf') || str_ends_with(strtolower($attachment->original_name), '.pdf'))
            <iframe class="doc" src="{{ $fileUrl }}" title="{{ $attachment->original_name }}"></iframe>
        @else
            <p>هذا النوع يُفتح للتحميل ثم الطباعة من البرنامج.</p>
            <a href="{{ route('claims.attachments.download', [$claim, $attachment]) }}">تحميل الملف</a>
        @endif
    </div>
</body>
</html>
