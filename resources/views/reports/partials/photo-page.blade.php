@php
    $title = $title ?? '';
    $attachment = $attachment ?? null;
@endphp
@if ($attachment && $attachment->isImage())
    <div class="sheet photo-page">
        <div class="photo-title">{{ $title }}</div>
        <figure>
            <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="">
        </figure>
    </div>
@elseif ($attachment)
    <div class="sheet photo-page">
        <div class="photo-title">{{ $title }}</div>
        <div class="file">مرفق: {{ $attachment->original_name }}</div>
    </div>
@endif
