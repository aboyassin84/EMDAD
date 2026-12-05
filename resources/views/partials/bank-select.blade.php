@php
    $name = $name ?? 'bank_name';
    $value = $value ?? '';
    $class = $class ?? 'form-select';
    $placeholder = $placeholder ?? 'اختياري';
    $id = $id ?? null;
    $banks = config('banks');
@endphp
<select @if ($name !== '') name="{{ $name }}" @endif @if ($id) id="{{ $id }}" @endif class="{{ $class }} js-bank-select" data-placeholder="{{ $placeholder }}">
    <option value="">{{ $placeholder }}</option>
    @foreach ($banks as $bank)
        <option value="{{ $bank }}" @selected($value === $bank)>{{ $bank }}</option>
    @endforeach
    @if ($value !== '' && ! in_array($value, $banks, true))
        <option value="{{ $value }}" selected>{{ $value }}</option>
    @endif
</select>
