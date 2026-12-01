<label class="form-label">اسم الصنف</label>
<input class="form-control mb-2" name="name" value="{{ old('name', $item->name ?? '') }}" required>
<label class="form-label">الفئة</label>
<select class="form-select mb-2" name="category_id" required>
    <option value="">اختر الفئة</option>
    @foreach ($categories as $category)
        <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id ?? '') == $category->id)>{{ $category->name }}</option>
    @endforeach
</select>
<label class="form-label">الوحدة</label>
<input class="form-control mb-2" name="unit" value="{{ old('unit', $item->unit ?? 'قطعة') }}" required>
<label class="form-label">نسبة الربح الافتراضية %</label>
<input class="form-control mb-2" type="number" step="0.001" min="0" name="default_profit_percent" value="{{ old('default_profit_percent', $item->default_profit_percent ?? 0) }}" required>
<label class="form-label">ملاحظات</label>
<textarea class="form-control" name="notes">{{ old('notes', $item->notes ?? '') }}</textarea>
