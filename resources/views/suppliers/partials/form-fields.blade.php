@php
    $supplier = $supplier ?? null;
    $named = $named ?? true;
    $ids = array_merge([
        'name' => 'sfName',
        'category_id' => 'sfCategory',
        'phone' => 'sfPhone',
        'referred_by' => 'sfReferred',
        'beneficiary_name' => 'sfBeneficiary',
        'bank_name' => 'sfBank',
        'account_number' => 'sfAccount',
        'notes' => 'sfNotes',
    ], $ids ?? []);
    $banks = config('banks');
    $currentBank = old('bank_name', $supplier->bank_name ?? '');
    $showNotes = $showNotes ?? true;
    $attr = function (string $key) use ($named, $ids): string {
        $html = 'id="'.e($ids[$key]).'"';
        if ($named) {
            $html .= ' name="'.$key.'"';
        }

        return $html;
    };
@endphp
<div class="sf-grid" data-supplier-dup-url="{{ route('suppliers.duplicates') }}">
    <section class="sf-card">
        <div class="sf-card-head"><i class="fas fa-user-tie"></i> بيانات المورد</div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['name'] }}">اسم المورد <span class="text-danger">*</span></label>
                <input class="form-control" {!! $attr('name') !!} value="{{ old('name', $supplier->name ?? '') }}" required placeholder="اسم النشاط أو الشركة">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['category_id'] }}">الفئة <span class="text-danger">*</span></label>
                <div class="input-group">
                    <select class="form-select js-category-select" {!! $attr('category_id') !!} required>
                        <option value="">اختر الفئة</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $supplier->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-outline-primary js-open-quick-category" title="إضافة فئة">+</button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['phone'] }}">الهاتف</label>
                <input class="form-control js-supplier-dup" data-dup-field="phone" {!! $attr('phone') !!} value="{{ old('phone', $supplier->phone ?? '') }}" placeholder="09xxxxxxxx" dir="ltr">
                <div class="form-text text-warning fw-bold d-none js-supplier-dup-hint" data-for="phone"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['referred_by'] }}">عن طريق</label>
                <input class="form-control" {!! $attr('referred_by') !!} value="{{ old('referred_by', $supplier->referred_by ?? '') }}" placeholder="من عرّف المورد">
            </div>
        </div>
    </section>

    <section class="sf-card">
        <div class="sf-card-head"><i class="fas fa-building-columns"></i> الحساب والتحويل</div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="{{ $ids['beneficiary_name'] }}">الاسم الثلاثي للمستفيد</label>
                <input class="form-control" {!! $attr('beneficiary_name') !!} value="{{ old('beneficiary_name', $supplier->beneficiary_name ?? '') }}" placeholder="كما يظهر في الحساب المصرفي">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['bank_name'] }}">المصرف / المحفظة</label>
                <select class="form-select js-bank-select" {!! $attr('bank_name') !!} data-placeholder="ابحث واختر المصرف">
                    <option value="">اختر المصرف أو المحفظة</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank }}" @selected($currentBank === $bank)>{{ $bank }}</option>
                    @endforeach
                    @if ($currentBank !== '' && ! in_array($currentBank, $banks, true))
                        <option value="{{ $currentBank }}" selected>{{ $currentBank }}</option>
                    @endif
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $ids['account_number'] }}">رقم الحساب</label>
                <input class="form-control js-supplier-dup" data-dup-field="account" {!! $attr('account_number') !!} value="{{ old('account_number', $supplier->account_number ?? '') }}" placeholder="رقم الحساب أو المحفظة" dir="ltr">
                <div class="form-text text-warning fw-bold d-none js-supplier-dup-hint" data-for="account"></div>
            </div>
            @if ($showNotes)
                <div class="col-12">
                    <label class="form-label" for="{{ $ids['notes'] }}">ملاحظات</label>
                    <textarea class="form-control" {!! $attr('notes') !!} rows="2" placeholder="اختياري">{{ old('notes', $supplier->notes ?? '') }}</textarea>
                </div>
            @endif
        </div>
    </section>
</div>
