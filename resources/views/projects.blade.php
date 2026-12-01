@extends('layouts.app')
@section('title', 'المشاريع')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="alert text-white text-center fw-bold bg-dark mb-0">
            <h4 class="mb-0"><i class="fas fa-folder-open me-2"></i> إدارة المشاريع</h4>
        </div>
        <div class="card-body">
            @include('partials.alerts')
            @can('إضافة')
            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fas fa-plus-circle me-1"></i> إضافة مشروع
            </button>
            @endcan
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center DataTable">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>الوصف</th>
                            <th>الحالة</th>
                            <th>الفواتير</th>
                            <th>طلب الإدارة</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($projects as $project)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="fw-bold">{{ $project->name }}</td>
                                <td>{{ $project->description ?: '—' }}</td>
                                <td>
                                    <span class="badge {{ $project->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $project->is_active ? 'نشط' : 'غير نشط' }}
                                    </span>
                                </td>
                                <td>{{ $project->invoices_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('projects.attachments.store', $project) }}" enctype="multipart/form-data" data-confirm-title="تأكيد رفع طلب الإدارة">
                                        @csrf
                                        <input type="file" name="attachments[]" class="form-control form-control-sm mb-1" multiple accept="image/*,.pdf" required>
                                        <button class="btn btn-sm btn-outline-primary">رفع الطلب</button>
                                    </form>
                                    @foreach ($project->attachments as $attachment)
                                        <div class="small mt-1">
                                            <a href="{{ route('projects.attachments.download', [$project, $attachment]) }}">{{ $attachment->original_name }}</a>
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    @can('تعديل')
                                    <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal{{ $project->id }}">تعديل</button>
                                    @if ($project->invoices_count == 0)
                                    <form action="{{ route('projects.destroy', $project) }}" method="POST" class="d-inline" data-confirm-title="تأكيد حذف المشروع">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">حذف</button>
                                    </form>
                                    @endif
                                    @endcan
                                </td>
                            </tr>
                            <div class="modal fade" id="editModal{{ $project->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('projects.update', $project) }}" method="POST">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h5 class="modal-title">تعديل المشروع</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body">
                                                <label class="form-label">الاسم</label>
                                                <input class="form-control mb-2" name="name" value="{{ $project->name }}" required>
                                                <label class="form-label">الوصف</label>
                                                <textarea class="form-control mb-2" name="description">{{ $project->description }}</textarea>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act{{ $project->id }}" {{ $project->is_active ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="act{{ $project->id }}">نشط</label>
                                                </div>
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
            <form action="{{ route('projects.store') }}" method="POST">
                @csrf
                <div class="modal-header"><h5 class="modal-title">إضافة مشروع</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="form-label">الاسم</label>
                    <input class="form-control mb-2" name="name" required>
                    <label class="form-label">الوصف</label>
                    <textarea class="form-control mb-2" name="description"></textarea>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="addActive" checked>
                        <label class="form-check-label" for="addActive">نشط</label>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-primary">حفظ</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
