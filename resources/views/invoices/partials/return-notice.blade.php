@if ($invoice->hasReturns())
    @php
        $print = $print ?? false;
        $details = $invoice->returnDetails();
        $showSupplier = $details->pluck('supplier_name')->filter()->unique()->count() > 1;
        $original = $invoice->originalGoodsCost();
        $returned = $invoice->returnAmount();
        $remaining = $invoice->goodsCost();
    @endphp
    <div class="{{ $print ? 'return-notice' : 'alert alert-warning fw-bold' }}">
        <div>
            تنبيه: كانت الفاتورة أصلاً @money($original)
            وتم استرجاع أصناف منها بقيمة @money($returned)
            — المتبقي @money($remaining).
        </div>
        @if ($details->isNotEmpty())
            <table class="{{ $print ? 'return-items' : 'table table-sm table-bordered text-center mt-2 mb-0 bg-white' }}">
                <thead>
                    <tr>
                        @if ($showSupplier)
                            <th>المورد</th>
                        @endif
                        <th>الصنف المسترجع</th>
                        <th>العدد</th>
                        <th>القيمة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($details as $row)
                        <tr>
                            @if ($showSupplier)
                                <td>{{ $row->supplier_name ?: '—' }}</td>
                            @endif
                            <td>{{ $row->item_name }}</td>
                            <td>{{ \App\Support\Money::quantity($row->quantity) }}</td>
                            <td>@money($row->amount)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif
