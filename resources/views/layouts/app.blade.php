<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Content-Language" content="{{ app()->getLocale() }}">

    <title>@yield('title', config('app.name', 'Laravel'))</title>
    @include('partials.social-meta')
    <link rel="icon" href="{{ asset('img/emdad-logo.png') }}" type="image/png">


    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Libraries -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap{{ app()->getLocale() === 'ar' ? '.rtl' : '' }}.min.css"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">


    <link rel="stylesheet" href="{{ asset('/assets/css/rtl.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app-shell.css') }}?v={{ @filemtime(public_path('assets/css/app-shell.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/emdad.css') }}?v={{ @filemtime(public_path('assets/css/emdad.css')) }}">

    <script>
        if (localStorage.getItem('emdad.sidebar.collapsed') !== '0') {
            document.documentElement.classList.add('sb-collapsed');
        }
    </script>
</head>

<body class="app-body d-flex flex-column min-vh-100">
    <div class="flex-grow-1 bg-gray-100">
        
        @include('layouts.navigation')
        @include('partials.topbar')


        <!-- Page Content -->
        <main>
            <div class="container mt-0">
                <div class="row justify-content-center">
                    <div class="col-12">
                                      <div class="card shadow-sm page-shell">
                            @yield('content')
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    @include('layouts.footer')
    @include('partials.quick-category-modal')

    <!-- JS Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <!-- JSZip for Excel export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <!-- App Scripts -->
    <script src="{{ asset('assets/js/app.js') }}?v={{ @filemtime(public_path('assets/js/app.js')) }}"></script>
    <script src="{{ asset('assets/js/emdad-ui.js') }}?v={{ @filemtime(public_path('assets/js/emdad-ui.js')) }}"></script>
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: box-shadow 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.10);
        }

        .table {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .btn {
            border-radius: 8px;
            padding: 8px 16px;
        }

        .table th,
        .table td,
        table.dataTable thead th,
        table.dataTable thead td,
        table.dataTable tbody th,
        table.dataTable tbody td {
            text-align: center !important;
            vertical-align: middle !important;
        }

        .table thead,
        .table thead.table-dark,
        table.dataTable thead {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%) !important;
            --bs-table-bg: transparent;
            --bs-table-accent-bg: transparent;
        }

        .table thead th,
        .table thead td,
        .table-dark th,
        table.dataTable thead th,
        table.dataTable thead td {
            background: transparent !important;
            color: #fff !important;
            font-weight: 700 !important;
            border: none !important;
            border-left: 1px solid rgba(255, 255, 255, .15) !important;
        }

        .table thead th:last-child,
        table.dataTable thead th:last-child {
            border-left: none !important;
        }

        select.form-select,
        select.form-control {
            height: 44px;
            border: 0;
            border-radius: 14px;
            background-color: #f7fbff;
            color: #163f6e;
            font-weight: 700;
            text-align: center;
            text-align-last: center;
            box-shadow: inset 0 0 0 1.5px #c9d8ea, 0 8px 18px rgba(22, 63, 110, .06);
        }

        .dataTables_length select.form-select {
            height: 34px;
            border-radius: 999px;
            box-shadow: inset 0 0 0 1.5px #c9d8ea;
            font-weight: 600;
        }

        .dataTables_wrapper .dt-toolbar,
        .dataTables_wrapper .top-bar {
            display: grid !important;
            grid-template-columns: minmax(140px, 1fr) minmax(220px, 2fr) minmax(180px, 1fr);
            align-items: center;
            gap: 12px;
        }
        .dt-toolbar-start { justify-self: start; }
        .dt-toolbar-center { justify-self: center; width: 100%; display: flex; justify-content: center; }
        .dt-toolbar-end { justify-self: end; }
        .ims-search-box { position: relative; width: min(420px, 100%); }
        .ims-search-box i {
            position: absolute; right: 16px; top: 50%; transform: translateY(-50%);
            color: #d4a856; pointer-events: none;
        }
        .dataTables_filter { float: none !important; text-align: center !important; margin: 0 !important; }
        .dataTables_filter input,
        .ims-search-box input {
            width: 100% !important; height: 42px !important;
            border-radius: 999px !important; border: 2px solid #d4a856 !important;
            background: #fffdf6 !important; color: #1a2029 !important;
            font-weight: 700 !important; text-align: center !important;
            padding: 8px 44px !important;
            box-shadow: 0 6px 16px rgba(212, 168, 86, .16) !important;
        }
        .dataTables_filter input:focus,
        .ims-search-box input:focus {
            border-color: #1a2029 !important;
            box-shadow: 0 0 0 4px rgba(212, 168, 86, .28) !important;
            outline: none !important;
        }
        .buttons-copy, .buttons-copyHtml5 { display: none !important; }
        .dt-btn-excel, .buttons-excel {
            background: linear-gradient(135deg, #1e7e34, #28a745) !important;
            color: #fff !important; border: 0 !important; font-weight: 800 !important;
            border-radius: 999px !important; padding: 8px 18px !important;
            box-shadow: 0 6px 14px rgba(40, 167, 69, .28) !important;
        }
        .dt-btn-print, .buttons-print {
            background: #1a2029 !important; color: #f0d39a !important;
            border: 1px solid #d4a856 !important; font-weight: 800 !important;
            border-radius: 999px !important; padding: 8px 18px !important;
            box-shadow: 0 6px 14px rgba(26, 32, 41, .22) !important;
        }
        @media (max-width: 992px) {
            .dataTables_wrapper .dt-toolbar,
            .dataTables_wrapper .top-bar {
                grid-template-columns: 1fr !important;
                justify-items: center !important;
            }
            .dt-toolbar-start, .dt-toolbar-center, .dt-toolbar-end {
                justify-self: center !important; width: 100%;
                display: flex; justify-content: center;
            }
        }

        .ts-wrapper.form-select,
        .ts-wrapper.single,
        .ts-wrapper.multi {
            min-height: 44px;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 14px !important;
            background-color: #f7fbff !important;
            box-shadow: inset 0 0 0 1.5px #c9d8ea, 0 8px 18px rgba(22, 63, 110, .06) !important;
        }
        .ts-control {
            border: 0 !important;
            background: transparent !important;
            min-height: 44px;
            padding: 6px 12px !important;
            font-weight: 700;
            color: #163f6e;
        }
        .ts-wrapper.focus .ts-control {
            box-shadow: none !important;
        }
        .ts-dropdown {
            border-radius: 12px !important;
            border: 1px solid #d4a856 !important;
            z-index: 1080;
        }
        .ts-wrapper.multi .ts-control > .item {
            background: #1a2140 !important;
            color: #f0d39a !important;
            border: 0 !important;
            border-radius: 999px !important;
        }

        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            min-height: 44px;
            border: 0 !important;
            border-radius: 14px !important;
            background-color: #f7fbff !important;
            box-shadow: inset 0 0 0 1.5px #c9d8ea, 0 8px 18px rgba(22, 63, 110, .06) !important;
        }

        .select2-container--default .select2-selection--single {
            height: 44px !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='%23163f6e' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round' viewBox='0 0 24 24'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: left 14px center !important;
            background-size: 14px !important;
        }

        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--multiple,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        select.form-select:focus,
        select.form-control:focus {
            background-color: #fff !important;
            box-shadow: inset 0 0 0 2px #d4a856, 0 0 0 4px rgba(212, 168, 86, .22) !important;
            outline: none;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            display: none !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered,
        .select2-container--default .select2-selection--multiple .select2-selection__rendered,
        .select2-results__option {
            text-align: center !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 44px !important;
            padding-left: 38px !important;
            padding-right: 38px !important;
            color: #163f6e !important;
            font-weight: 700 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #7d91a8 !important;
            font-weight: 600 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__clear {
            position: absolute;
            top: 0;
            right: 8px;
            left: auto;
            float: none;
            height: 44px;
            line-height: 44px;
            margin: 0;
            color: #8aa0b8;
            font-size: 18px;
            font-weight: 700;
        }

        .select2-container--default .select2-dropdown {
            border: 0 !important;
            border-radius: 14px !important;
            overflow: hidden;
            margin-top: 6px;
            box-shadow: 0 18px 40px rgba(22, 63, 110, .16) !important;
        }

        .select2-container--default .select2-results__option {
            padding: 10px 14px !important;
            color: #163f6e;
            font-weight: 700;
        }

        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background: #163f6e !important;
            color: #fff !important;
        }

        .dataTables_filter input,
        .select2-container--open .select2-search__field,
        input[type="search"],
        #moduleSearch,
        #navPaletteInput {
            height: 40px !important;
            border: 0 !important;
            border-radius: 999px !important;
            padding: 0 44px 0 16px !important;
            background-color: #f7fbff !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%23163f6e' stroke-width='2' stroke-linecap='round' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3.5-3.5'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 14px center !important;
            background-size: 16px !important;
            box-shadow: inset 0 0 0 1.5px #c9d8ea, 0 8px 18px rgba(22, 63, 110, .08) !important;
            color: #163f6e !important;
            font-weight: 700 !important;
            text-align: right !important;
        }

        .dataTables_filter input:focus,
        .select2-container--open .select2-search__field:focus,
        input[type="search"]:focus,
        #moduleSearch:focus,
        #navPaletteInput:focus {
            outline: none !important;
            background-color: #fff !important;
            box-shadow: inset 0 0 0 2px #d4a856, 0 0 0 4px rgba(212, 168, 86, .22) !important;
        }

        .select2-container--open .select2-search--dropdown {
            padding: 8px 10px 4px !important;
            background: #f4f8fc;
        }

        .select2-container--open .select2-search__field {
            width: 100% !important;
            margin: 0 !important;
        }

        #navPaletteInput {
            color: #111 !important;
            caret-color: #111 !important;
            background-color: #fff !important;
            background-image: none !important;
            box-shadow: none !important;
            height: 40px !important;
            padding: 0 12px !important;
            text-align: center !important;
            -webkit-text-fill-color: #111 !important;
        }
        #navPaletteInput::placeholder {
            color: #6b7280 !important;
            -webkit-text-fill-color: #6b7280 !important;
            opacity: 1 !important;
            text-align: center;
        }

        .badge {
            font-size: 0.9rem;
            padding: 6px 12px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.05);
        }
    </style>
    <script>
    const companyName = "{{ config('app.company_name') }}";
    const companyTagline = "{{ config('app.company_tagline') }}";
    const logoUrl = "{{ asset('img/emdad-logo.png') }}";
    const currentUserName = "{{ Auth::user()->name ?? 'مستخدم غير معروف' }}";
</script>

    <script>
        $(document).ready(function() {
            // إعدادات Toastr
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "showDuration": "300",
                "hideDuration": "1000",
                "timeOut": "5000",
                "extendedTimeOut": "1000",
                "showEasing": "swing",
                "hideEasing": "linear",
                "showMethod": "fadeIn",
                "hideMethod": "fadeOut"
            };

            // التحقق من وجود رسائل Laravel وإظهارها باستخدام Toastr
            @if (session()->has('success'))
                toastr.success("{{ session('success') }}");
            @endif

            @if (session()->has('error'))
                toastr.error("{{ session('error') }}");
            @endif

            @if (session()->has('info'))
                toastr.info("{{ session('info') }}");
            @endif

            @if (session()->has('warning'))
                toastr.warning("{{ session('warning') }}");
            @endif

            @if ($errors->any())
                @foreach ($errors->all() as $error)
                    toastr.error("{{ $error }}");
                @endforeach
            @endif
        });

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

    </script>
    @stack('scripts')

</body>

</html>
