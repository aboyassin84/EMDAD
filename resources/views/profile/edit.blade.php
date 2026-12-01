@extends('layouts.app')

@section('title', 'تحديث الملف الشخصي')

@section('content')
    <div class="container py-5">
        <div class="row">
            
            @can('منظومة')
            <div class="col-12 mb-4">
                {{-- قسم تحديث معلومات الملف الشخصي --}}
                <div class="card shadow border-0">
                    <div class="card-body" id="container">
                        <h3 class="card-title text-primary">
                            {{ __('تحديث المعلومات الشخصية') }}
                        </h3>
                        <p class="card-text text-muted">
                            {{ __('قم بتحديث بيانات حسابك مثل الاسم والبريد الإلكتروني.') }}
                        </p>
                        <div class="mt-3">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </div>
                </div>
            </div>
            @endcan

            <div class="col-12 mb-4">
                {{-- قسم تحديث كلمة المرور --}}
                <div class="card shadow border-0">
                    <div class="card-body">
                        <h3 class="card-title text-primary">
                            {{ __('تغيير كلمة المرور') }}
                        </h3>
                        <p class="card-text text-muted">
                            {{ __('احرص على اختيار كلمة مرور قوية لضمان حماية حسابك.') }}
                        </p>
                        <div class="mt-3">
                            @include('profile.partials.update-password-form')
                        </div>
                    </div>
                </div>
            </div>

            @can('منظومة')
                <div class="col-12">
                    {{-- قسم حذف الحساب --}}
                    <div class="card shadow border-0">
                        <div class="card-body">
                            <h3 class="card-title text-danger">
                                {{ __('حذف الحساب') }}
                            </h3>
                            <p class="card-text text-muted">
                                {{ __('عند حذف حسابك، سيتم فقدان جميع بياناتك بشكل دائم. تأكد من حفظ أي معلومات هامة قبل المتابعة.') }}
                            </p>
                            <div class="mt-3">
                                @include('profile.partials.delete-user-form')
                            </div>
                        </div>
                    </div>
                </div>
            @endcan
        </div>
    </div>
@endsection
