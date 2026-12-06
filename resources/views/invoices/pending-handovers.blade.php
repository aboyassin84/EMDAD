@extends('layouts.app')
@section('title', 'استلام متبقّي')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('invoices.index') }}" class="btn btn-light btn-sm">رجوع</a>
        <h4 class="mb-0">فواتير متبقّي لها استلام</h4>
        <span class="stat-chip">{{ $invoices->count() }} فاتورة</span>
    </div>
    @include('partials.alerts')

    @if ($invoices->isEmpty())
        <div class="alert alert-success fw-bold">لا يوجد أصناف معلّقة على محضر تسليم.</div>
    @else
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle DataTable">
                <thead class="table-dark">
                    <tr>
                        <th>الفاتورة</th>
                        <th>المطالبة</th>
                        <th>المشروع</th>
                        <th>المتبقّي</th>
                        <th>الموردون المتبقّون</th>
                        <th>محاضر سابقة</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        @php
                            $left = $invoice->pendingHandoverItems();
                            $names = $left->map(fn ($line) => $line->supplierName())->unique()->values();
                        @endphp
                        <tr>
                            <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                            <td>
                                @if ($invoice->claim)
                                    <a href="{{ route('claims.show', $invoice->claim) }}">{{ $invoice->claim->number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $invoice->project->name ?? '—' }}</td>
                            <td class="fw-bold">{{ $left->count() }} صنف</td>
                            <td>{{ $names->implode('، ') }}</td>
                            <td>{{ $invoice->handovers->count() }}</td>
                            <td>
                                <a class="btn btn-sm btn-primary" href="{{ route('invoices.handover', $invoice) }}">طباعة المحضر المتبقّي</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
