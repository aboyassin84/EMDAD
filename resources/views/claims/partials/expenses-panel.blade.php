@php
    $editable = auth()->user()?->can('تعديل') && $claim->canEditExpenses();
    $withProfit = $claim->isExpenses();
    $availableExpenses = $availableExpenses ?? collect();
@endphp
@if ($editable || $claim->expenses->isNotEmpty())
    <div class="emdad-panel mb-3">
        <div class="emdad-panel-head">مصروفات المطالبة</div>
        @if ($editable)
            <form method="POST" action="{{ route('claims.expenses.update', $claim) }}" id="claimExpensesForm" data-confirm-title="تأكيد تعديل مصروفات المطالبة">
                @csrf @method('PUT')
                @if ($withProfit)
                    <div class="p-3 pb-0">
                        <label class="form-label">نسبة الربح %</label>
                        <input type="number" step="0.001" min="0" max="1000" name="profit_percent" class="form-control" style="max-width:160px" value="{{ old('profit_percent', $claim->expenses->first()->profit_percent ?? 0) }}">
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>#</th>
                                <th>البيان</th>
                                <th>المبلغ</th>
                                <th>اسم المستفيد</th>
                                <th>المصرف</th>
                                <th>رقم الحساب</th>
                                @if ($withProfit)
                                    <th>ربح %</th>
                                    <th>الربح</th>
                                    <th>بعد الربح</th>
                                @endif
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="claimExpensesBody">
                            @foreach ($claim->expenses as $i => $row)
                                <tr class="claim-exp-row">
                                    <td class="ce-num">{{ $loop->iteration }}</td>
                                    <td>
                                        <input type="hidden" name="expense_lines[{{ $i }}][id]" value="{{ $row->id }}">
                                        <input type="text" name="expense_lines[{{ $i }}][title]" class="form-control form-control-sm" value="{{ $row->expense->title ?? '' }}" required>
                                    </td>
                                    <td><input type="number" step="0.001" min="0.001" name="expense_lines[{{ $i }}][amount]" class="form-control form-control-sm claim-exp-amt" value="{{ $row->frozen_amount }}" required></td>
                                    <td><input type="text" name="expense_lines[{{ $i }}][beneficiary_name]" class="form-control form-control-sm" value="{{ $row->expense->beneficiary_name ?? '' }}" placeholder="اختياري"></td>
                                    <td>
                                        @include('partials.bank-select', [
                                            'name' => 'expense_lines['.$i.'][bank_name]',
                                            'value' => $row->expense->bank_name ?? '',
                                            'class' => 'form-select form-select-sm',
                                        ])
                                    </td>
                                    <td><input type="text" name="expense_lines[{{ $i }}][account_number]" class="form-control form-control-sm" dir="ltr" value="{{ $row->expense->account_number ?? '' }}" placeholder="اختياري"></td>
                                    @if ($withProfit)
                                        <td>@money($row->profit_percent) %</td>
                                        <td>@money($row->frozen_profit)</td>
                                        <td>@money($row->frozen_after)</td>
                                    @endif
                                    <td>
                                        <button form="del-exp-{{ $row->id }}" class="btn btn-sm btn-outline-danger">حذف</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 d-flex flex-wrap gap-2 align-items-center justify-content-between">
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-emdad-save"><i class="fas fa-floppy-disk"></i> حفظ تعديلات المصروفات</button>
                        <button type="button" class="btn btn-success" id="addClaimExpense">إضافة مصروف</button>
                    </div>
                    <div class="fw-bold">إجمالي المصروفات: <span id="eCost">@money($claim->expenseTotal())</span></div>
                </div>
                @if ($availableExpenses->isNotEmpty())
                    <div class="px-3 pb-3">
                        <div class="small text-muted mb-2">مصروفات محفوظة وغير مصروفة:</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($availableExpenses as $expense)
                                <button type="button" class="btn btn-sm btn-outline-secondary add-saved-expense"
                                        data-id="{{ $expense->id }}"
                                        data-title="{{ $expense->title }}"
                                        data-amount="{{ $expense->amount }}"
                                        data-beneficiary="{{ $expense->beneficiary_name }}"
                                        data-bank="{{ $expense->bank_name }}"
                                        data-account="{{ $expense->account_number }}">
                                    {{ $expense->number }} — {{ $expense->title }} (@money($expense->amount))
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </form>
            @foreach ($claim->expenses as $row)
                <form id="del-exp-{{ $row->id }}" method="POST" action="{{ route('claims.expenses.destroy', [$claim, $row]) }}" data-confirm-title="تأكيد حذف المصروف من المطالبة">
                    @csrf @method('DELETE')
                </form>
            @endforeach
            <template id="claimExpenseTpl">
                <tr class="claim-exp-row claim-exp-new">
                    <td class="ce-num">+</td>
                    <td>
                        <input type="hidden" name="expense_lines[__i__][expense_id]" value="" class="claim-exp-id">
                        <input type="text" name="expense_lines[__i__][title]" class="form-control form-control-sm" placeholder="بيان المصروف" required>
                    </td>
                    <td><input type="number" step="0.001" min="0.001" name="expense_lines[__i__][amount]" class="form-control form-control-sm claim-exp-amt" required></td>
                    <td><input type="text" name="expense_lines[__i__][beneficiary_name]" class="form-control form-control-sm" placeholder="اختياري"></td>
                    <td>
                        @include('partials.bank-select', [
                            'name' => 'expense_lines[__i__][bank_name]',
                            'value' => '',
                            'class' => 'form-select form-select-sm',
                        ])
                    </td>
                    <td><input type="text" name="expense_lines[__i__][account_number]" class="form-control form-control-sm" dir="ltr" placeholder="اختياري"></td>
                    @if ($withProfit)
                        <td class="text-muted">—</td>
                        <td class="text-muted">—</td>
                        <td class="text-muted">—</td>
                    @endif
                    <td><button type="button" class="btn btn-sm btn-outline-danger ce-remove">حذف</button></td>
                </tr>
            </template>
        @else
            <div class="table-responsive">
                <table class="table table-bordered text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            @if ($withProfit)
                                <th>الرقم</th>
                            @endif
                            <th>البيان</th>
                            <th>المبلغ</th>
                            <th>اسم المستفيد</th>
                            <th>المصرف</th>
                            <th>رقم الحساب</th>
                            @if ($withProfit)
                                <th>ربح %</th>
                                <th>الربح</th>
                                <th>بعد الربح</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claim->expenses as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                @if ($withProfit)
                                    <td>{{ $row->expense->number ?? '—' }}</td>
                                @endif
                                <td>{{ $row->expense->title ?? '—' }}</td>
                                <td>@money($row->frozen_amount)</td>
                                <td>{{ $row->expense->beneficiary_name ?? '—' }}</td>
                                <td>{{ $row->expense->bank_name ?: '—' }}</td>
                                <td>{{ $row->expense->account_number ?: '—' }}</td>
                                @if ($withProfit)
                                    <td>@money($row->profit_percent) %</td>
                                    <td>@money($row->frozen_profit)</td>
                                    <td>@money($row->frozen_after)</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
