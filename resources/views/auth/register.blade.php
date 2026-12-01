@extends('layouts.app')
@section('title', 'إضافة مستخدم')

@section('content')
<div class="container-fluid page-pad">
    <div class="alert text-white text-center fw-bold bg-dark mb-3">
        <h4 class="mb-0"><i class="fas fa-user-plus me-2"></i> إضافة مستخدم</h4>
        <div class="small mt-1 opacity-75">إنشاء حساب جديد للدخول إلى منظومة إمداد</div>
    </div>
    @include('partials.alerts')

    <div class="row justify-content-center">
        <div class="col-lg-7 col-xl-6">
            <div class="emdad-panel">
                <div class="emdad-panel-head">بيانات المستخدم</div>
                <div class="p-4">
                    <form method="POST" action="{{ route('register') }}" data-confirm-title="تأكيد إضافة المستخدم">
                        @csrf

                        @if (session('status'))
                            <div class="alert alert-success">{{ session('status') }}</div>
                        @endif

                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">الاسم</label>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                class="form-control form-control-lg @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                autocomplete="name"
                                placeholder="اسم المستخدم">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">البريد الإلكتروني</label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                class="form-control form-control-lg @error('email') is-invalid @enderror"
                                value="{{ old('email') }}"
                                required
                                autocomplete="username"
                                placeholder="user@example.com">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">كلمة المرور</label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control form-control-lg @error('password') is-invalid @enderror"
                                required
                                autocomplete="new-password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-bold">تأكيد كلمة المرور</label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="form-control form-control-lg @error('password_confirmation') is-invalid @enderror"
                                required
                                autocomplete="new-password">
                            @error('password_confirmation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary btn-lg px-4">
                                <i class="fas fa-user-plus me-1"></i> حفظ المستخدم
                            </button>
                            <a href="{{ route('users.index') }}" class="btn btn-outline-dark btn-lg">إدارة المستخدمين</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
