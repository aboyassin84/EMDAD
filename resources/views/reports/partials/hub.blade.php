@php
    $group = $group ?? 'invoices';
    $current = $current ?? '';
@endphp
@if ($group === 'invoices')
    <div class="report-hub">
        <a class="{{ $current === 'ledger' ? 'active' : '' }}" href="{{ route('reports.invoices') }}">كشف الفواتير</a>
        <a class="{{ $current === 'profit' ? 'active' : '' }}" href="{{ route('reports.invoice-profit') }}">ربح الفواتير</a>
    </div>
@elseif ($group === 'items')
    <div class="report-hub">
        <a class="{{ $current === 'balances' ? 'active' : '' }}" href="{{ route('reports.item-balances') }}">أرصدة الأصناف</a>
        <a class="{{ $current === 'profit' ? 'active' : '' }}" href="{{ route('reports.item-profit') }}">ربح الأصناف</a>
        <a class="{{ $current === 'prices' ? 'active' : '' }}" href="{{ route('reports.item-prices') }}">أسعار الشراء</a>
    </div>
@endif
