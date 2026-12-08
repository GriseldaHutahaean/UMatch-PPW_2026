<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMatch Admin Portal</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Scoped styling so the Admin Login Portal matches the ADM-01 design without altering public pages */
        body#adm-body {
            background-color: #f6f8f9 !important;
            background-image: none !important;
            color: #0f172a !important;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            margin: 0;
        }

        body#adm-body > main.adm-shell {
            background-color: #f6f8f9 !important;
            background-image: none !important;
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .adm-left {
            position: relative;
            display: none;
            width: 41%;
            min-width: 420px;
            flex-shrink: 0;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background-color: #0b2427;
            background-image: radial-gradient(circle at 22% 88%, rgba(16, 135, 123, 0.22), transparent 55%);
            padding: 40px 48px;
            color: #ffffff;
        }

        @media (min-width: 1024px) {
            .adm-left {
                display: flex;
            }
        }

        .adm-ring {
            position: absolute;
            top: -110px;
            right: -110px;
            height: 360px;
            width: 360px;
            border-radius: 9999px;
            border: 42px solid rgba(255, 255, 255, 0.035);
            pointer-events: none;
        }

        .adm-brand {
            position: relative;
            z-index: 10;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            width: fit-content;
        }

        .adm-brand-logo {
            display: flex;
            height: 36px;
            width: 36px;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background-color: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .adm-brand-title {
            display: block;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: #ffffff;
        }

        .adm-brand-sub {
            display: block;
            margin-top: 2px;
            font-size: 9.5px;
            font-weight: 600;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #8ea6a9;
        }

        .adm-hero {
            position: relative;
            z-index: 10;
            max-width: 410px;
        }

        .adm-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background-color: rgba(255, 255, 255, 0.06);
            padding: 7px 14px;
            font-size: 11.5px;
            font-weight: 600;
            color: #62d6c6;
        }

        .adm-headline {
            margin: 26px 0 0;
            font-size: 40px;
            font-weight: 800;
            line-height: 1.14;
            letter-spacing: -0.025em;
            color: #ffffff;
        }

        @media (min-width: 1280px) {
            .adm-headline {
                font-size: 44px;
            }
        }

        .adm-desc {
            margin: 20px 0 0;
            font-size: 13.5px;
            font-weight: 500;
            line-height: 1.65;
            color: #90a7aa;
        }

        .adm-left-footer {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 11px;
            font-weight: 500;
            color: #637d80;
        }

        .adm-right {
            flex: 1;
            display: flex;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            background-color: #f6f8f9;
            padding: 36px 24px;
        }

        .adm-container {
            width: 100%;
            max-width: 410px;
        }

        .adm-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #009e91;
        }

        .adm-title {
            margin: 8px 0 0;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.025em;
            color: #0f172a;
        }

        .adm-subtitle {
            margin: 8px 0 0;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.5;
            color: #64748b;
        }

        .adm-card {
            margin-top: 28px;
            border-radius: 18px;
            border: 1px solid #e9eef1;
            background-color: #ffffff;
            padding: 28px;
            box-shadow: 0 20px 50px -15px rgba(15, 23, 42, 0.08);
        }

        @media (min-width: 640px) {
            .adm-card {
                padding: 32px;
            }
        }

        .adm-label {
            display: block;
            margin-bottom: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
        }

        .adm-input-wrap {
            position: relative;
        }

        .adm-input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
            display: flex;
            align-items: center;
        }

        body#adm-body input.adm-input {
            height: 44px;
            width: 100%;
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            background-color: #ffffff;
            padding-left: 40px;
            padding-right: 14px;
            font-size: 13.5px;
            color: #0f172a;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        body#adm-body input.adm-input.adm-input-pw {
            padding-right: 44px;
        }

        body#adm-body input.adm-input::placeholder {
            color: #94a3b8;
        }

        body#adm-body input.adm-input:focus {
            border-color: #009e91;
            box-shadow: 0 0 0 3px rgba(0, 158, 145, 0.14);
        }

        body#adm-body input.adm-input.adm-input-invalid {
            border-color: #ef4444;
            background-color: #fef2f2;
        }

        .adm-toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 2px;
            display: flex;
            align-items: center;
            transition: color 150ms ease;
        }

        .adm-toggle-pw:hover {
            color: #475569;
        }

        .adm-checkbox {
            height: 16px;
            width: 16px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            accent-color: #009e91;
            cursor: pointer;
        }

        .adm-forgot-btn {
            background: transparent;
            border: none;
            padding: 0;
            font-size: 12.5px;
            font-weight: 700;
            color: #009e91;
            cursor: pointer;
            transition: color 150ms ease;
        }

        .adm-forgot-btn:hover {
            color: #007d73;
            text-decoration: underline;
        }

        .adm-submit-btn {
            position: relative;
            height: 46px;
            width: 100%;
            border: none;
            border-radius: 11px;
            background-color: #009e91;
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 22px -8px rgba(0, 158, 145, 0.55);
            transition: background-color 150ms ease, transform 150ms ease;
        }

        .adm-submit-btn:hover:not(:disabled) {
            background-color: #00877c;
        }

        .adm-submit-btn:disabled {
            opacity: 0.7;
            cursor: wait;
        }

        .adm-note {
            margin: 18px 0 0;
            text-align: center;
            font-size: 11px;
            line-height: 1.55;
            color: #94a3b8;
        }
    </style>
</head>
<body id="adm-body">

<main class="adm-shell">

    {{-- Left panel: Dark teal Admin Console branding --}}
    <section class="adm-left">
        <div class="adm-ring" aria-hidden="true"></div>

        {{-- Brand mark --}}
        <a href="{{ route('admin.login') }}" class="adm-brand">
            <span class="adm-brand-logo">
                <x-logo size="22" />
            </span>
            <span>
                <span class="adm-brand-title">UMatch</span>
                <span class="adm-brand-sub">Admin Console</span>
            </span>
        </a>

        {{-- Hero copy --}}
        <div class="adm-hero">
            <div class="adm-badge">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                Akses internal terenkripsi
            </div>

            <h1 class="adm-headline">
                Satu ruang kendali<br>
                untuk ekosistem yang<br>
                terus bertumbuh.
            </h1>

            <p class="adm-desc">
                Verifikasi, moderasi, dan pantau kesehatan platform UMatch<br>
                dengan keputusan yang tercatat dan transparan.
            </p>
        </div>

        {{-- Footer --}}
        <div class="adm-left-footer">
            <span>UMatch Internal</span>
            <span aria-hidden="true">•</span>
            <span>Secure Console v2.6</span>
        </div>
    </section>

    {{-- Right panel: Clean light login area --}}
    <section class="adm-right">
        <div class="adm-container">

            {{-- Mobile logo --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#0b2427]">
                    <x-logo size="22" />
                </span>
                <div>
                    <span class="block text-base font-extrabold leading-tight text-slate-900">UMatch</span>
                    <span class="block text-[9.5px] font-semibold uppercase tracking-widest text-slate-500">Admin Console</span>
                </div>
            </div>

            {{-- Session-expired banner --}}
            @if ($sessionExpired)
                <div class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Your session has expired. Please sign in again.</span>
                </div>
            @endif

            {{-- Header --}}
            <div class="adm-eyebrow">ADM-01 · Admin Login</div>
            <h2 class="adm-title">Selamat datang kembali</h2>
            <p class="adm-subtitle">Masuk menggunakan akun internal yang diberikan oleh tim UMatch.</p>

            {{-- Login Card --}}
            <div class="adm-card">
                <form id="admin-login-form" action="{{ route('admin.login.store') }}" method="POST" novalidate class="space-y-5">
                    @csrf

                    {{-- Username --}}
                    <div>
                        <label for="username" class="adm-label">Username</label>
                        <div class="adm-input-wrap">
                            <span class="adm-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </span>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                autocomplete="username"
                                required
                                class="adm-input @error('username') adm-input-invalid @enderror"
                                placeholder="griselda"
                            >
                        </div>
                        @error('username')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="adm-label">Password</label>
                        <div class="adm-input-wrap">
                            <span class="adm-input-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                class="adm-input adm-input-pw @error('password') adm-input-invalid @enderror"
                                placeholder="••••••••"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                class="adm-toggle-pw"
                                aria-label="Toggle password visibility"
                            >
                                <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg id="eye-off-icon" class="hidden" xmlns="http://www.w3.org/2000/svg" width="17" height="17" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Remember Me & Internal Forgot Password --}}
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="flex cursor-pointer select-none items-center gap-2 text-[12.5px] font-medium text-slate-600">
                            <input
                                type="checkbox"
                                name="remember"
                                class="adm-checkbox"
                            >
                            Ingat saya
                        </label>
                        <button type="button" id="forgot-password-trigger" class="adm-forgot-btn">
                            Lupa password?
                        </button>
                    </div>

                    {{-- AJAX error area --}}
                    <p id="admin-login-error" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700"></p>

                    {{-- Submit button --}}
                    <button
                        type="submit"
                        id="admin-login-btn"
                        class="adm-submit-btn"
                    >
                        <span id="admin-login-btn-text" class="flex items-center justify-center gap-2">
                            Masuk ke Admin Panel
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </span>
                        <span id="admin-login-spinner" class="absolute inset-0 hidden items-center justify-center">
                            <svg class="h-5 w-5 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </span>
                    </button>
                </form>

                {{-- No public registration notice --}}
                <p class="adm-note">
                    Tidak ada pendaftaran publik. Permintaan akses baru diproses oleh tim UMatch.
                </p>
            </div>
        </div>
    </section>

</main>

{{-- Internal Password Reset Modal --}}
<div id="forgot-password-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/40 px-4">
    <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="forgot-modal-title">
        <div class="flex items-center justify-between">
            <h3 id="forgot-modal-title" class="text-base font-extrabold text-slate-900">Pemulihan Password Internal</h3>
            <button type="button" id="forgot-modal-close" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-slate-600">
            Pemulihan atau perubahan password administrator hanya dapat diproses melalui prosedur internal oleh <strong>System Owner UMatch</strong>.
        </p>
        <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2.5 text-[11px] font-medium text-slate-500">
            Hubungi System Owner atau pengelola infrastruktur internal untuk mengajukan reset kredensial akun administrator resmi.
        </p>
        <button type="button" id="forgot-modal-ok" class="adm-submit-btn mt-5" style="height: 40px; font-size: 12.5px;">
            Mengerti
        </button>
    </div>
</div>

<script>
(function () {
    'use strict';

    // Show / hide password toggle
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.getElementById('toggle-password');
    const eyeIcon = document.getElementById('eye-icon');
    const eyeOffIcon = document.getElementById('eye-off-icon');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            eyeIcon.classList.toggle('hidden', isHidden);
            eyeOffIcon.classList.toggle('hidden', !isHidden);
        });
    }

    // Internal forgot password modal
    const forgotModal = document.getElementById('forgot-password-modal');
    const forgotTrigger = document.getElementById('forgot-password-trigger');
    const forgotClose = document.getElementById('forgot-modal-close');
    const forgotOk = document.getElementById('forgot-modal-ok');

    function closeForgotModal() {
        forgotModal.classList.add('hidden');
        forgotModal.classList.remove('flex');
    }

    if (forgotTrigger && forgotModal) {
        forgotTrigger.addEventListener('click', function () {
            forgotModal.classList.remove('hidden');
            forgotModal.classList.add('flex');
        });
        forgotClose.addEventListener('click', closeForgotModal);
        forgotOk.addEventListener('click', closeForgotModal);
        forgotModal.addEventListener('click', function (event) {
            if (event.target === forgotModal) {
                closeForgotModal();
            }
        });
    }

    // AJAX form submission with loading state
    const form = document.getElementById('admin-login-form');
    const errorEl = document.getElementById('admin-login-error');
    const btn = document.getElementById('admin-login-btn');
    const btnText = document.getElementById('admin-login-btn-text');
    const spinner = document.getElementById('admin-login-spinner');

    if (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            errorEl.textContent = '';
            errorEl.classList.add('hidden');
            btn.disabled = true;
            btnText.classList.add('hidden');
            spinner.classList.remove('hidden');
            spinner.classList.add('flex');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const data = await response.json();

                if (response.ok && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }

                throw new Error(data.message || 'Login failed. Please try again.');
            } catch (error) {
                errorEl.textContent = error.message;
                errorEl.classList.remove('hidden');
                btn.disabled = false;
                btnText.classList.remove('hidden');
                spinner.classList.add('hidden');
                spinner.classList.remove('flex');
            }
        });
    }
}());
</script>

</body>
</html>
