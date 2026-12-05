@php
    $sources = $claim->appliedReturnSources();
    $print = $print ?? false;
    $variant = $variant ?? ($print ? 'print' : 'alert');
    $showSupplier = $sources->pluck('supplier_name')->unique()->count() > 1;
    $wrapClass = match ($variant) {
        'print' => 'credit-origin',
        'embed' => 'invoice-return-embed mt-3',
        default => 'alert alert-warning mt-2 mb-0 py-2',
    };
    $tableClass = $variant === 'print'
        ? 'credit-items'
        : 'table table-sm table-bordered text-center mb-0 bg-white';
@endphp
@if ($claim->hasReturnCredit())
    <div class="{{ $wrapClass }}">
        <div class="{{ $variant === 'alert' ? 'fw-bold mb-2' : 'small fw-bold mb-2' }}">الأصناف المرتجعة</div>
        @if ($sources->isNotEmpty())
            <table class="{{ $tableClass }}">
                <thead>
                    <tr>
                        @if ($showSupplier)
                            <th>المورد</th>
                        @endif
                        <th>الصنف</th>
                        <th>العدد</th>
                        <th>القيمة</th>
                        <th>من فاتورة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sources as $src)
                        @php
                            $invoiceUrl = ($variant !== 'print' && $src->invoice_id)
                                ? route('invoices.show', $src->invoice_id)
                                : null;
                        @endphp
                        <tr>
                            @if ($showSupplier)
                                <td>{{ $src->supplier_name }}</td>
                            @endif
                            <td>
                                @if ($invoiceUrl)
                                    <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" class="fw-bold" title="فتح الفاتورة الأصلية في صفحة جديدة">{{ $src->item_name ?: '—' }}</a>
                                @else
                                    {{ $src->item_name ?: '—' }}
                                @endif
                            </td>
                            <td>{{ \App\Support\Money::quantity($src->quantity) }}</td>
                            <td>@money($src->amount)</td>
                            <td>
                                @if ($invoiceUrl)
                                    <a href="{{ $invoiceUrl }}" target="_blank" rel="noopener" class="fw-bold" title="فتح الفاتورة الأصلية في صفحة جديدة">{{ $src->invoice_number }}</a>
                                @else
                                    {{ $src->invoice_number }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div>تم خصم مرتجع بقيمة @money($claim->returnCreditTotal()) من أصل المطالبة.</div>
        @endif
    </div>
@endif
