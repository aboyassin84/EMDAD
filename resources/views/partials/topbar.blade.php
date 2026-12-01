<header class="app-topbar no-print" id="appTopbar">
    <div class="tb-start">
        <button type="button" class="tb-icon-btn" id="sidebarToggle" aria-label="إظهار أو إخفاء القائمة" title="القائمة">
            <i class="fas fa-bars"></i>
        </button>
        <div class="tb-heading">
            <span class="tb-section" id="tbSection" hidden></span>
            <h1 class="tb-title" id="tbTitle">@yield('title', 'إمداد')</h1>
        </div>
    </div>
    <div class="tb-center">
        <button type="button" class="tb-search" id="tbSearch" title="بحث عن صفحة">
            <i class="fas fa-search"></i>
            <span class="tb-search-label">ابحث عن الصفحة</span>
            <kbd>Ctrl K</kbd>
        </button>
    </div>
    <div class="tb-end">
        @auth
            <form method="POST" action="{{ route('logout') }}" class="m-0" data-no-confirm>
                @csrf
                <button type="submit" class="tb-logout" title="تسجيل الخروج">
                    <i class="fas fa-right-from-bracket"></i>
                    <span>تسجيل الخروج</span>
                </button>
            </form>
        @endauth
    </div>
</header>
