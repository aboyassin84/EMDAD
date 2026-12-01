@extends('layouts.app')
@section('title', 'الفئات')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0"><i class="fas fa-tags me-2"></i> إدارة الفئات</h4>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            @can('إضافة')
            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة فئة
            </button>
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الوصف</th>
                            <th>الأصناف</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $category->name }}</td>
                                <td>{{ $category->description ?: '—' }}</td>
                                <td>{{ $category->items_count }}</td>
                                <td>
                                    @can('تعديل')
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $category->id }}">تعديل</button>
                                    @if ($category->items_count == 0)
                                    <form action="{{ route('categories.destroy', $category) }}" method="POST" class="d-inline" data-confirm-title="تأكيد حذف الفئة">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">حذف</button>
                                    </form>
                                    @endif
                                    @endcan
                                </td>
                            </tr>
                            <div class="modal fade" id="editModal{{ $category->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('categories.update', $category) }}" method="POST">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h5 class="modal-title">تعديل الفئة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <label class="form-label">الاسم</label>
                                                <input class="form-control mb-2" name="name" value="{{ $category->name }}" required>
                                                <label class="form-label">الوصف</label>
                                                <textarea class="form-control" name="description">{{ $category->description }}</textarea>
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
            <form action="{{ route('categories.store') }}" method="POST">
                @csrf
                <div class="modal-header"><h5 class="modal-title">إضافة فئة</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">الاسم</label>
                    <input class="form-control mb-2" name="name" required>
                    <label class="form-label">الوصف</label>
                    <textarea class="form-control" name="description"></textarea>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
