<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ trim((string) config('app.company_name', 'شركة إمداد')) }} — منظومة إمداد</title>
    @include('partials.social-meta')
    <link rel="icon" href="{{ asset('img/logoo.png') }}" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #0b0d10;
            --card: #12161b;
            --gold: #d4a856;
            --gold-light: #f0d39a;
            --gold-deep: #b88a33;
            --text: #eef0f3;
            --muted: #8f99a6;
            --line: rgba(255, 255, 255, .1);
            --danger: #ff7a70;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body { height: 100%; margin: 0; }

        body {
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            color: var(--text);
            background: var(--bg);
            display: grid;
            place-items: center;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ========== الخلفية ========== */
        .backdrop {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background:
                radial-gradient(50% 55% at 50% 45%, rgba(212, 168, 86, .12), transparent 70%),
                linear-gradient(180deg, #0d1014, var(--bg));
        }

        /* ========== البطاقة ========== */
        .card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            padding: 40px 38px 30px;
            border-radius: 22px;
            background: linear-gradient(180deg, #1b2129 0%, #12161b 55%, #0f1317 100%);
            border: 1px solid rgba(212, 168, 86, .3);
            box-shadow:
                /* لمعة الحافة العلوية وعمق الحافة السفلية */
                inset 0 1px 0 rgba(255, 255, 255, .09),
                inset 0 -1px 0 rgba(0, 0, 0, .55),
                /* سُمك البطاقة (إحساس البروز) */
                0 2px 0 rgba(212, 168, 86, .22),
                0 7px 0 -1px #0a0c0f,
                0 8px 0 -1px rgba(212, 168, 86, .12),
                /* ظلال متدرجة على السطح */
                0 16px 28px -8px rgba(0, 0, 0, .65),
                0 38px 70px -18px rgba(0, 0, 0, .85),
                0 70px 120px -30px rgba(0, 0, 0, .9),
                /* هالة ذهبية خفيفة */
                0 0 70px -24px rgba(212, 168, 86, .3);
        }

        /* ظل ملامسة ناعم تحت البطاقة */
        .card::after {
            content: "";
            position: absolute;
            inset-inline: 8%;
            bottom: -34px;
            height: 26px;
            border-radius: 50%;
            background: radial-gradient(closest-side, rgba(0, 0, 0, .65), transparent);
            filter: blur(6px);
            z-index: -1;
        }

        .brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 30px;
        }

        .brand img {
            width: 200px;
            height: 120px;
            object-fit: contain;
            border-radius: 18px;
            background: #fff;
            padding: 0px;
            border: 2px solid var(--gold);
            box-shadow: 0 10px 26px -8px rgba(212, 168, 86, .5);
            margin-bottom: 16px;
        }

        .brand .name {
            font-size: 24px;
            font-weight: 800;
            color: var(--gold-light);
            line-height: 1.4;
        }

        .brand .sub {
            margin-top: 2px;
            font-size: 14.5px;
            color: var(--muted);
        }

        .alert {
            display: flex;
            gap: 10px;
            padding: 11px 14px;
            margin-bottom: 20px;
            border: 1px solid rgba(255, 122, 112, .35);
            border-radius: 10px;
            background: rgba(255, 122, 112, .08);
            color: var(--danger);
            font-size: 13.5px;
            line-height: 1.7;
        }

        .alert svg { flex: none; margin-top: 3px; }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #d3d9e0;
        }

        .control { position: relative; }

        .control .lead {
            position: absolute;
            inset-inline-start: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gold);
            display: flex;
            pointer-events: none;
        }

        .control input {
            width: 100%;
            height: 52px;
            padding-inline: 46px;
            text-align: center !important;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: rgba(255, 255, 255, .06);
            color: var(--text);
            font: inherit;
            font-size: 15px;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        /* البريد/اسم المستخدم يُكتب من اليسار لليمين لكن يبقى في المنتصف */
        .control input[name="login"],
        .control input[name="password"] { direction: ltr; unicode-bidi: plaintext; }

        .control input:hover { border-color: rgba(255, 255, 255, .2); }

        .control input:focus {
            outline: none;
            background: rgba(255, 255, 255, .09);
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 168, 86, .2);
        }

        .control input.invalid { border-color: var(--danger); }

        .control input:-webkit-autofill {
            -webkit-text-fill-color: var(--text);
            -webkit-box-shadow: 0 0 0 40px #1b2027 inset;
            caret-color: var(--text);
        }

        .toggle {
            position: absolute;
            inset-inline-end: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
        }

        .toggle:hover { color: var(--text); background: rgba(255, 255, 255, .07); }
        .toggle:focus-visible { outline: 2px solid var(--gold); }

        .field-error { margin-top: 6px; color: var(--danger); font-size: 12.5px; }

        .remember {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 4px 0 6px;
            user-select: none;
        }

        .remember input {
            width: 18px;
            height: 18px;
            accent-color: var(--gold);
            cursor: pointer;
            flex: none;
        }

        .remember label {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: #d3d9e0;
            cursor: pointer;
        }

        .caps-hint { display: none; margin-top: 6px; color: var(--gold); font-size: 12.5px; }
        .caps-hint.on { display: block; }

        .btn {
            width: 100%;
            height: 54px;
            margin-top: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(180deg, var(--gold-light) 0%, var(--gold) 45%, var(--gold-deep) 100%);
            color: #1a1407;
            font: inherit;
            font-size: 17px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 10px 26px -10px rgba(212, 168, 86, .6), inset 0 1px 0 rgba(255, 255, 255, .45);
            transition: filter .15s, transform .1s;
        }

        .btn:hover { filter: brightness(1.07); }
        .btn:active { transform: translateY(1px); }
        .btn:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
        .btn[disabled] { filter: saturate(.7); cursor: progress; }

        .copyright {
            margin-top: 26px;
            padding-top: 18px;
            border-top: 1px solid var(--line);
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        .spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(26, 20, 7, .3);
            border-top-color: #1a1407;
            border-radius: 50%;
            animation: spin .7s linear infinite;
        }
        .btn.loading .spinner { display: inline-block; }
        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 480px) {
            body { padding: 16px; }
            .card { padding: 32px 24px 24px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>

<body>

    <div class="backdrop" aria-hidden="true"></div>

    <main class="card">

        <div class="brand">
            <img src="{{ asset('/img/emdad-logo.png') }}" alt="{{ config('app.company_name') }}">
            <div class="name">{{ config('app.company_name') }}</div>
            <div class="sub">{{ config('app.company_tagline') }}</div>
        </div>

        @if (session('error') || $errors->any())
            <div class="alert" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                <div>{{ session('error') ?? $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate data-no-confirm autocomplete="on">
            @csrf

            <div class="field">
                <label for="login">البريد الإلكتروني</label>
                <div class="control">
                    <span class="lead">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    </span>
                    <input type="text" id="login" name="login" value="{{ old('login') }}"
                           autocomplete="username" autofocus required
                           class="@error('login') invalid @enderror" inputmode="email">
                </div>
                @error('login') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label for="password">كلمة المرور</label>
                <div class="control">
                    <span class="lead">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required
                           class="@error('password') invalid @enderror">
                    <button type="button" class="toggle" id="togglePassword" aria-label="إظهار كلمة المرور" aria-pressed="false">
                        <svg id="eyeOn" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg id="eyeOff" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.3 2 12 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <div class="caps-hint" id="capsHint">مفتاح Caps Lock مفعّل.</div>
                @error('password') <div class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="remember">
                <input type="checkbox" name="remember" id="remember" value="1" {{ old('remember', '1') ? 'checked' : '' }}>
                <label for="remember">تذكرني</label>
            </div>

            <button type="submit" class="btn" id="submitBtn">
                <span class="spinner" aria-hidden="true"></span>
                <span id="btnText">تسجيل الدخول</span>
            </button>
        </form>

        <div class="copyright">
            جميع الحقوق محفوظة &copy; {{ date('Y') }}
            {{ trim((string) config('app.company_name', 'شركة إمداد')) }}
        </div>
    </main>

<script>
    (function () {
        var pwd = document.getElementById('password');
        var toggle = document.getElementById('togglePassword');
        var eyeOn = document.getElementById('eyeOn');
        var eyeOff = document.getElementById('eyeOff');
        var caps = document.getElementById('capsHint');
        var form = document.getElementById('loginForm');
        var btn = document.getElementById('submitBtn');
        var btnText = document.getElementById('btnText');

        toggle.addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            eyeOn.style.display = show ? 'none' : '';
            eyeOff.style.display = show ? '' : 'none';
            toggle.setAttribute('aria-pressed', show);
            toggle.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        });

        function checkCaps(e) {
            if (e.getModifierState) caps.classList.toggle('on', e.getModifierState('CapsLock'));
        }
        pwd.addEventListener('keydown', checkCaps);
        pwd.addEventListener('keyup', checkCaps);
        pwd.addEventListener('blur', function () { caps.classList.remove('on'); });

        var loginInput = document.getElementById('login');
        try {
            if (loginInput && !loginInput.value) {
                var savedLogin = localStorage.getItem('emdad.login');
                if (savedLogin) loginInput.value = savedLogin;
            }
        } catch (e) {}

        form.addEventListener('submit', function () {
            try {
                if (loginInput && loginInput.value) localStorage.setItem('emdad.login', loginInput.value);
            } catch (e) {}
            btn.disabled = true;
            btn.classList.add('loading');
            btnText.textContent = 'جارٍ تسجيل الدخول…';
        });
    })();
</script>
</body>
</html>
