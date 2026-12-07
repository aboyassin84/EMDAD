@php
    $title = $title ?? '';
    $attachment = $attachment ?? null;
@endphp
@if ($attachment && $attachment->isImage())
    <div class="sheet photo-page">
        <div class="photo-title">{{ $title }}</div>
        <figure>
            <img src="{{ $attachment->publicUrl() }}" alt="{{ $attachment->original_name }}">
        </figure>
    </div>
@elseif ($attachment && $attachment->isPdf())
    <div class="pdf-host" data-pdf-src="{{ $attachment->publicUrl() }}" data-pdf-title="{{ $title }}"></div>
@elseif ($attachment)
    <div class="sheet photo-page">
        <div class="photo-title">{{ $title }}</div>
        <div class="file">مرفق: {{ $attachment->original_name }}</div>
    </div>
@endif
