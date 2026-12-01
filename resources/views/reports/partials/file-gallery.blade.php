@php
    $files = ($files ?? collect())->values();
    $title = $title ?? '';
@endphp
@if ($title)
    <div class="kicker">{{ $title }}</div>
@endif
@if ($files->isEmpty())
    <div class="empty">لا توجد صور لهذا البند.</div>
@else
    <div class="gallery">
        @foreach ($files->filter->isImage() as $attachment)
            <figure>
                <img src="{{ asset('storage/'.$attachment->file_path) }}" alt="">
                <figcaption>{{ $attachment->kindLabel() }}@if($attachment->supplier) — {{ $attachment->supplier->name }}@endif</figcaption>
            </figure>
        @endforeach
    </div>
    @foreach ($files->reject->isImage() as $attachment)
        <div class="file">{{ $attachment->kindLabel() }}: {{ $attachment->original_name }}</div>
    @endforeach
@endif
