<div class="mark"><img src="{{ asset('img/emdad-logo.png') }}" alt=""></div>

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

<div class="seal">مطالبة {{ $claim->typeLabel() }} رسمية</div>

<div class="meta">
    <div><span>رقم المطالبة</span><strong>{{ $claim->number }}</strong></div>
    <div><span>تاريخ المطالبة</span><strong>{{ $claim->claim_date->format('Y-m-d') }}</strong></div>
    <div><span>المشروع</span><strong>{{ $claim->project->name ?? '—' }}</strong></div>
    <div><span>الحالة</span><strong>{{ $claim->isSettled() ? 'مستلمة' : 'صادرة' }}</strong></div>
</div>

<div class="letter">
    <h3>السادة / الإدارة المالية </h3>
    <div>تحية طيبة وبعد،</div>
    <div>
        @if ($claim->isFunding())
            نتقدم إليكم بهذه <strong>مطالبة التمويل</strong> لإيداع مبلغ في خزينة الشركة قبل تنفيذ المشتريات.
        @elseif ($claim->isExpenses())
            نتقدم إليكم بهذه <strong>مطالبة المصروفات العامة</strong> المبينة في الجدول أدناه.
        @elseif ($claim->isSuppliers())
            نتقدم إليكم بهذه <strong>مطالبة موردين</strong> لتحصيل المبالغ المعتمدة لكل مورد بعد موافقة الإدارة على عروض الأسعار، ثم تنفيذ الشراء.
        @else
            نتقدم إليكم بهذه <strong>المطالبة المالية</strong> عن فواتير المشتريات المبينة أدناه،
            والمحتسبة بالقيمة الأصلية (تكلفة الشراء) دون إضافة الأرباح.
        @endif
    </div>
</div>

@if ($claim->isSuppliers())
    @php $showCredit = $claim->hasReturnCredit(); @endphp
    <table class="lines">
        <thead>
            <tr>
                <th>#</th>
                <th>المورد</th>
                <th>المصرف</th>
                <th>رقم الحساب</th>
                <th>اسم المستفيد</th>
                <th>البيان</th>
                @if ($showCredit)
                    <th>أصل المبلغ</th>
                    <th>مرتجع</th>
                @endif
                <th>الصافي للتحويل</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($claim->suppliers as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->supplier_name }}@if ($row->isCompletion()) — استكمال فرق سعر@endif</td>
                    <td>{{ $row->bank_name ?: '—' }}</td>
                    <td>{{ $row->account_number ?: '—' }}</td>
                    <td>{{ $row->beneficiary_name ?: '—' }}</td>
                    <td>{{ $row->description ?: ($row->isCompletion() ? 'استكمال فرق سعر سابق' : '—') }}</td>
                    @if ($showCredit)
                        <td>@money($row->amount)</td>
                        <td>{{ (float) $row->credit_applied > 0 ? \App\Support\Money::format($row->credit_applied) : '—' }}</td>
                    @endif
                    <td>@money($row->netAmount())</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">إجمالي مطالبة الموردين ({{ $claim->suppliers->count() }})</td>
                @if ($showCredit)
                    <td>@money($claim->originalSupplierTotal())</td>
                    <td>@money($claim->returnCreditTotal())</td>
                @endif
                <td>@money($claim->supplierTotal())</td>
            </tr>
        </tfoot>
            </table>
            @include('claims.partials.return-sources', ['print' => true])
            @if ($claim->expenses->isNotEmpty())
                <table class="lines">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>مصروف ضمن المطالبة</th>
                            <th>اسم المستفيد</th>
                            <th>المصرف</th>
                            <th>رقم الحساب</th>
                            <th>المبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claim->expenses as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $row->expense->title ?? '—' }}</td>
                                <td>{{ $row->expense->beneficiary_name ?: '—' }}</td>
                                <td>{{ $row->expense->bank_name ?: '—' }}</td>
                                <td>{{ $row->expense->account_number ?: '—' }}</td>
                                <td>@money($row->frozen_amount)</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($claim->expenses->count() > 1)
                        <tfoot>
                            <tr>
                                <td colspan="5">إجمالي المصروفات ({{ $claim->expenses->count() }})</td>
                                <td>@money($claim->expenseTotal())</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @endif
        @elseif ($claim->isExpenses())
    @if ($claim->relatedClaim)
        <p>مرتبطة بالمطالبة {{ $claim->relatedClaim->number }}</p>
    @endif
    <table class="lines">
        <thead>
            <tr>
                <th>#</th>
                <th>رقم المصروف</th>
                <th>التاريخ</th>
                <th>البيان</th>
                <th>اسم المستفيد</th>
                <th>المصرف</th>
                <th>رقم الحساب</th>
                <th>المبلغ</th>
                <th>ربح %</th>
                <th>الربح</th>
                <th>بعد الربح</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($claim->expenses as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->expense->number ?? '—' }}</td>
                    <td>{{ optional($row->expense?->expense_date)->format('Y-m-d') }}</td>
                    <td>{{ $row->expense->title ?? '—' }}</td>
                    <td>{{ $row->expense->beneficiary_name ?: '—' }}</td>
                    <td>{{ $row->expense->bank_name ?: '—' }}</td>
                    <td>{{ $row->expense->account_number ?: '—' }}</td>
                    <td>@money($row->frozen_amount)</td>
                    <td>{{ \App\Support\Money::format($row->profit_percent) }}%</td>
                    <td>@money($row->frozen_profit)</td>
                    <td>@money($row->frozen_after)</td>
                </tr>
            @endforeach
        </tbody>
        @if ($claim->expenses->count() > 1)
            <tfoot>
                <tr>
                    <td colspan="7">إجمالي المصروفات ({{ $claim->expenses->count() }})</td>
                    <td>@money($claim->expenseTotal())</td>
                    <td></td>
                    <td>@money($claim->expenses->sum(fn ($row) => (float) $row->frozen_profit))</td>
                    <td>@money($claim->expenses->sum(fn ($row) => (float) $row->frozen_after))</td>
                </tr>
            </tfoot>
        @endif
    </table>
@elseif (! $claim->isFunding())
    <table class="lines">
        <thead>
            <tr>
                <th>#</th>
                <th>رقم الفاتورة</th>
                <th>التاريخ</th>
                <th>المشروع</th>
                <th>المورد</th>
                <th>الإجمالي الأصلي</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($claim->invoices as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $row->invoice->number ?? '—' }}</td>
                    <td>{{ optional($row->invoice?->invoice_date)->format('Y-m-d') }}</td>
                    <td>{{ $row->invoice->project->name ?? '—' }}</td>
                    <td>{{ $row->invoice?->suppliersLabel() ?? '—' }}</td>
                    <td>@money($row->frozen_total_cost)</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5">إجمالي المطالبة ({{ $claim->invoices->count() }})</td>
                <td>@money($claim->total_cost)</td>
            </tr>
        </tfoot>
    </table>
@endif

<div class="amount">
    <div class="k">قيمة المطالبة</div>
    <div class="v">@money($claim->total_cost)</div>
    <div class="ask">يُطلب سداد هذا المبلغ لصالح {{ config('app.company_name') }}</div>
</div>

<div class="chips">
    @if ($claim->isExpenses())
        <span class="chip">عدد المصروفات: {{ $claim->expenses->count() }}</span>
    @elseif ($claim->isSuppliers())
        <span class="chip">عدد الموردين: {{ $claim->suppliers->count() }}</span>
    @endif
    @if ($claim->notes)
        <span class="chip">{{ $claim->notes }}</span>
    @endif
</div>

<p class="note">
    @if ($claim->isFunding())
        مطالبة تمويل صادرة من منظومة إمداد. المبلغ المستلم فعلياً يُضاف إلى الخزينة بعد تأكيد الاستلام حتى لو اختلف عن القيمة المطالب بها.
    @elseif ($claim->isExpenses())
        مطالبة مصروفات عامة صادرة من منظومة إمداد.
    @else
        مطالبة موردين صادرة من منظومة إمداد لتحصيل المبالغ المعتمدة المبينة أعلاه.
    @endif
</p>
