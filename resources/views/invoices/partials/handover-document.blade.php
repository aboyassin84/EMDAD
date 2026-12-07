@php
    $handoverType = $handoverType ?? 'delivery';
    $isReturn = $handoverType === 'return';
    $companyLegal = config('app.company_tagline');
    $date = $isReturn
        ? ($invoice->returns->max('created_at') ?? now())
        : ((isset($handover) && $handover) ? ($handover->printed_at ?? $invoice->invoice_date) : now());
    $date = \Illuminate\Support\Carbon::parse($date);
    $dayName = $date->copy()->locale('ar')->translatedFormat('l');
    $d = $date->format('d');
    $m = $date->format('m');
    $y = $date->format('Y');
    $partyTwo = $invoice->project?->worksBranchLabel() ?? 'شعبة الأشغال';
    $items = $isReturn
        ? $invoice->returnedLines()
        : ($handoverItems ?? $invoice->items);
    $itemCount = $items->count();
    $handoverSeq = isset($handover) ? (int) $handover->sequence : null;
    $remainingCount = isset($handover)
        ? $invoice->items->count() - $invoice->items->filter(fn ($line) => $line->isDelivered())->count()
        : 0;
    $ordinals = ['أولاً', 'ثانياً', 'ثالثاً', 'رابعاً', 'خامساً', 'سادساً', 'سابعاً', 'ثامناً', 'تاسعاً', 'عاشراً'];
    $groups = $items->groupBy(fn ($line) => $line->item?->category_id ?: 0);
    $seq = 1;
@endphp
<div class="handover-sheet block">
    <div class="ho-mark"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
    <div class="head">
        <div class="brand">
            <div class="en">EMDAD</div>
            <h1>{{ config('app.company_name') }}</h1>
            <div class="tag">{{ config('app.company_tagline') }}</div>
        </div>
        <div class="logo-box">
            <img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد">
        </div>
    </div>
    <div class="seal">{{ $isReturn ? 'محضر استلام مرتجع' : 'محضر تسليم واستلام' }}@if ($handoverSeq) — دفعة {{ $handoverSeq }}@endif</div>
    <div class="meta">
        <div><span>رقم إشاري</span><strong>{{ $invoice->number }}@if ($handoverSeq)/{{ $handoverSeq }}@endif</strong></div>
        <div><span>التاريخ</span><strong>{{ $d }} / {{ $m }} / {{ $y }}</strong></div>
        <div><span>الطرف الثاني</span><strong>{{ $partyTwo }}</strong></div>
    </div>
    <div class="ho-body">
        @if ($isReturn)
            <p>
                إنه في يوم <strong>{{ $dayName }}</strong> الموافق <strong>{{ $d }} / {{ $m }} / {{ $y }}م</strong>،
                تم بعون الله وتوفيقه إجراء عملية <strong>استلام المرتجع</strong> بين كل من:
            </p>
            <p class="party">الطرف الأول: {{ $companyLegal }}.</p>
            <p class="party">الطرف الثاني: {{ $partyTwo }}</p>
            <p>
                حيث قام الطرف الثاني بإرجاع الأصناف المبينة تفصيلاً في الكشف المرفق بهذا المحضر إلى الطرف الأول،
                ويقتصر هذا المحضر على الكميات المرتجعة فقط دون بقية أصناف الفاتورة.
            </p>
            <p>
                وقد قام الطرف الأول بمعاينة واستلام الأصناف المرتجعة وفقاً لما هو موضح في الكشف المرفق من
                <strong>{{ $itemCount }}</strong> بند، على أن يتم إثبات أي نقص أو ملاحظة في الكشف المرفق.
            </p>
            <p>
                ويُعتبر الكشف المرفق جزءاً لا يتجزأ من هذا المحضر ومكملاً له، وتُعد البيانات الواردة به أساساً
                لعملية استلام المرتجع بين الطرفين.
            </p>
            <p>
                وبناءً عليه، تم تحرير هذا المحضر من نسختين أصليتين، تسلم كل طرف نسخة للعمل بموجبها،
                ثم يُرفع المحضر بعد التوقيع ضمن مستندات المطالبة.
            </p>
        @else
            <p>
                إنه في يوم <strong>{{ $dayName }}</strong> الموافق <strong>{{ $d }} / {{ $m }} / {{ $y }}م</strong>،
                تم بعون الله وتوفيقه إجراء عملية التسليم والاستلام بين كل من:
            </p>
            <p class="party">الطرف الأول: {{ $companyLegal }}.</p>
            <p class="party">الطرف الثاني: {{ $partyTwo }}</p>
            <p>
                حيث قام الطرف الأول بتسليم الطرف الثاني التجهيزات والمستلزمات تفصيلاً في الكشف المرفق بهذا المحضر،
                والذي يتضمن بيان الأصناف والكميات والمواصفات المطلوبة.
            </p>
            <p>
                وقد قام الطرف الثاني بمعاينة واستلام الأصناف وفقاً لما هو موضح في الكشف المرفق من
                <strong>{{ $itemCount }}</strong> بند، على أن يتم إثبات أي نقص أو ملاحظة، في الكشف المرفق.
            </p>
            @if ($handoverSeq && $remainingCount > 0)
            <p>
                يقتصر هذا المحضر على الأصناف المستلمة في هذه الدفعة فقط، ويبقى
                <strong>{{ $remainingCount }}</strong> بند مؤجّل يُحرَّر له محضر لاحق.
            </p>
            @endif
            <p>
                ويُعتبر الكشف المرفق جزءاً لا يتجزأ من هذا المحضر ومكملاً له، وتُعد البيانات الواردة به أساساً
                لعملية التسليم والاستلام بين الطرفين.
            </p>
            <p>
                وبناءً عليه، تم تحرير هذا المحضر من نسختين أصليتين، تسلم كل طرف نسخة للعمل بموجبها.
            </p>
        @endif
    </div>
    <div class="ho-signs">
        <div class="ho-sign">
            <h4>الطرف الأول</h4>
            <div class="who">{{ $companyLegal }}</div>
            <div class="fld">الاسم: <span class="dots"></span></div>
            <div class="fld">الصفة: <span class="dots"></span></div>
            <div class="fld">التوقيع: <span class="dots"></span></div>
        </div>
        <div class="ho-sign">
            <h4>الطرف الثاني</h4>
            <div class="who">{{ $partyTwo }}</div>
            <div class="fld">الاسم: <span class="dots"></span></div>
            <div class="fld">الصفة: <span class="dots"></span></div>
            <div class="fld">التوقيع: <span class="dots"></span></div>
        </div>
    </div>
    <div class="ho-page">الصفحة (1)</div>
</div>

<div class="handover-sheet block">
    <div class="ho-mark"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>
    <div class="head">
        <div class="brand">
            <div class="en">EMDAD</div>
            <h1>{{ config('app.company_name') }}</h1>
            <div class="tag">{{ config('app.company_tagline') }}</div>
        </div>
        <div class="logo-box">
            <img src="{{ asset('img/emdad-logo.png') }}" alt="شعار شركة إمداد">
        </div>
    </div>
    <div class="seal">{{ $isReturn ? 'كشف الأصناف المرتجعة' : 'كشف الأصناف المرفق' }} — {{ $invoice->number }}@if ($handoverSeq) / دفعة {{ $handoverSeq }}@endif</div>
    <table class="ho-items">
        <thead>
            <tr>
                <th style="width:8%">م</th>
                <th>الصنف</th>
                <th style="width:14%">{{ $isReturn ? 'كمية المرتجع' : 'العدد' }}</th>
                <th style="width:16%">{{ $isReturn ? 'الاستلام' : 'الاستلام' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($groups as $categoryId => $lines)
                @php
                    $catName = $lines->first()->item?->category?->name ?: 'أصناف أخرى';
                    $ord = $ordinals[$loop->index] ?? ($loop->iteration);
                @endphp
                <tr class="cat">
                    <td colspan="4">{{ $ord }}: {{ $catName }}</td>
                </tr>
                @foreach ($lines as $line)
                    @php
                        $qty = $isReturn ? $line->returnedQuantity() : (float) $line->quantity;
                        $qtyLabel = abs($qty - round($qty)) < 0.0005
                            ? (string) (int) round($qty)
                            : \App\Support\Money::format($qty);
                    @endphp
                    <tr>
                        <td>{{ $seq++ }}</td>
                        <td class="item">{{ $line->item->name ?? '—' }}</td>
                        <td>{{ $qtyLabel }}</td>
                        <td><span class="ho-box"></span></td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    <div class="ho-recv">
        <div class="fld">اسم المستلم: <span class="dots"></span></div>
        <div class="fld">الصفة: <span class="dots"></span></div>
        <div class="fld">التوقيع والختم: <span class="dots"></span></div>
        <div class="fld">{{ $isReturn ? 'تم استلام المرتجع' : 'تم التسليم' }}: <span class="ho-box"></span> نعم &nbsp;&nbsp; <span class="ho-box"></span> لا</div>
    </div>
    <div class="ho-page">الصفحة (2)</div>
</div>
