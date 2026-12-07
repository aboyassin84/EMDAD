@extends('layouts.app')
@section('title', 'رفع المستندات')

@section('content')
<div class="container-fluid p-3">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-file-arrow-up me-2"></i> رفع مستندات المطالبات</h4>
        <div class="small mt-1 opacity-75">اختر المطالبة الناقصة ثم ارفع الملفات من صفحة المستندات — فاتورة المورد والتحويل من هنا وليس من صفحة الفاتورة</div>
    </div>
    @include('partials.alerts')

    @if ($claims->isEmpty())
        <div class="emdad-panel p-4 text-center">
            <p class="mb-0">لا توجد مطالبة ينقصها مستندات حالياً.</p>
        </div>
    @else
        <div class="emdad-panel">
            <div class="emdad-panel-head">مطالبات ينقصها رفع مستندات ({{ $claims->count() }})</div>
            <div class="table-responsive">
                <table class="table table-bordered text-center align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>المطالبة</th>
                            <th>التاريخ</th>
                            <th>المشروع</th>
                            <th>الناقص</th>
                            <th>مستندات المورد</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($claims as $row)
                            <tr>
                                <td class="fw-bold"><a href="{{ route('claims.show', $row->claim) }}">{{ $row->claim->number }}</a></td>
                                <td>{{ $row->claim->claim_date->format('Y-m-d') }}</td>
                                <td>{{ $row->claim->project->name ?? '—' }}</td>
                                <td class="text-danger text-start small">{{ implode('، ', $row->gaps) }}</td>
                                <td>
                                    @forelse ($row->suppliers as $supplier)
                                        <a class="btn btn-sm btn-outline-dark mb-1" href="{{ route('claims.documents', ['claim' => $row->claim, 'line' => $supplier['line_id'] ?? null, 'supplier' => $supplier['id']]) }}">
                                            {{ $supplier['name'] }}
                                        </a>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td>
                                    <a class="btn btn-primary btn-sm" href="{{ route('claims.documents', $row->claim) }}">فتح صفحة المستندات</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
