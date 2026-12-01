@php
    $cards = $cards ?? [];
@endphp
@if ($cards !== [])
    <div class="row g-3 mb-3">
        @foreach ($cards as $card)
            @php
                $tone = $card['tone'] ?? 'original';
            @endphp
            <div class="{{ $card['col'] ?? 'col-md-3' }}">
                <div class="invoice-sum-card {{ $tone }}">
                    <div class="label">{{ $card['label'] }}</div>
                    <div class="value">{{ $card['value'] }}</div>
                </div>
            </div>
        @endforeach
    </div>
@endif
