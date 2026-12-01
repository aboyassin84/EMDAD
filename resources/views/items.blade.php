@extends('layouts.app')
@section('title', 'الأصناف')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0"><i class="fas fa-boxes-stacked me-2"></i> إدارة الأصناف</h4>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            @can('إضافة')
            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة صنف
            </button>
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الصنف</th>
                            <th>الفئة</th>
                            <th>الوحدة</th>
                            <th>نسبة الربح الافتراضية</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $item->name }}</td>
                                <td>{{ $item->category->name ?? '—' }}</td>
                                <td>{{ $item->unit }}</td>
                                <td>@money($item->default_profit_percent) %</td>
                                <td>
                                    @can('تعديل')
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $item->id }}">تعديل</button>
                                    @if ($item->invoice_items_count == 0)
                                    <form action="{{ route('items.destroy', $item) }}" method="POST" class="d-inline" data-confirm-title="تأكيد حذف الصنف">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">حذف</button>
                                    </form>
                                    @endif
                                    @endcan
                                </td>
                            </tr>
                            <div class="modal fade" id="editModal{{ $item->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('items.update', $item) }}" method="POST">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h5 class="modal-title">تعديل الصنف</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                @include('partials.item-fields', ['item' => $item, 'categories' => $categories])
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-success">حفظ</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('items.store') }}" method="POST">
                @csrf
                <div class="modal-header"><h5 class="modal-title">إضافة صنف</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    @include('partials.item-fields', ['item' => null, 'categories' => $categories])
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
