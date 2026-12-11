<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Station Sign In — {{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}</title>

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=3">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script>
        window.ABM_CONFIG = {
            storeName: @js($storeSettings->store_name ?? 'Abubakar Medical Store'),
            tagline: @js($storeSettings->tagline ?? 'PHARMACY INVENTORY SYSTEM'),
            isAuthenticated: false,
            sidebarCollapsed: false,
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-gradient-to-br from-[#0A291F] via-[#0F3A2C] to-[#081F18] flex items-center justify-center p-3 sm:p-4 font-sans text-slate-900 antialiased overflow-y-auto overflow-x-clip">
    <div
        x-data="{
            step: 'login',
            identifier: '',
            password: '',
            showPassword: false,
            loading: false,
            errorMessage: '',
            successMessage: '',

            forgotEmail: '',
            newPassword: '',
            confirmPassword: '',

            redirectAfterAuth(user) {
                const target = user?.role && user.role !== 'Admin' ? '/pos' : '/';
                window.location.href = target;
            },

            async submitLogin() {
                this.errorMessage = '';
                this.successMessage = '';
                if (!this.identifier.trim() || !this.password) {
                    this.errorMessage = 'Please enter both your email/username and password.';
                    return;
                }

                this.loading = true;
                try {
                    const res = await window.apiClient.post('/auth/login', {
                        username: this.identifier.trim(),
                        password: this.password,
                        requireVerification: false,
                    });

                    const data = res?.data || {};
                    window.abmAlert.toast(`Welcome back, ${data.user?.name || 'Staff'}!`, 'success');
                    this.redirectAfterAuth(data.user);
                } catch (err) {
                    this.errorMessage = err?.message || 'Sign in failed. Please check your credentials.';
                } finally {
                    this.loading = false;
                }
            },

            async submitForgotPassword() {
                this.errorMessage = '';
                this.successMessage = '';
                if (!this.forgotEmail.trim() || this.newPassword.length < 4) {
                    this.errorMessage = 'Please enter your email and a new password (min 4 characters).';
                    return;
                }
                if (this.newPassword !== this.confirmPassword) {
                    this.errorMessage = 'Passwords do not match.';
                    return;
                }

                this.loading = true;
                try {
                    await window.apiClient.post('/auth/forgot-password', {
                        email: this.forgotEmail.trim(),
                        newPassword: this.newPassword,
                    });
                    this.successMessage = 'Password reset successfully. You can now sign in.';
                    this.identifier = this.forgotEmail.trim();
                    this.password = '';
                    this.newPassword = '';
                    this.confirmPassword = '';
                    this.step = 'login';
                } catch (err) {
                    this.errorMessage = err?.message || 'Unable to reset password.';
                } finally {
                    this.loading = false;
                }
            }
        }"
        class="w-full max-w-[calc(100vw-24px)] sm:max-w-[390px] my-auto bg-white rounded-2xl shadow-2xl border border-emerald-900/20 overflow-hidden"
    >
        {{-- Top Brand Banner --}}
        <div class="bg-gradient-to-br from-[#0F3A2C] via-[#134D3A] to-[#0B2D22] px-4 sm:px-6 py-4 sm:py-5 text-center text-white relative">
            <div class="w-12 h-12 sm:w-14 sm:h-14 mx-auto rounded-xl bg-white p-1.5 flex items-center justify-center shadow-lg ring-2 ring-emerald-300/40 mb-2 overflow-hidden">
                <img src="{{ asset('images/logo.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-full h-full object-contain">
            </div>
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight leading-snug">{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}</h1>
            <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-200/90 mt-0.5">
                {{ $storeSettings->tagline ?? 'PHARMACY INVENTORY & POS SYSTEM' }}
            </p>
            <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 border border-white/15 text-[10.5px] font-semibold text-emerald-100">
                <i data-lucide="lock" class="w-3 h-3"></i>
                <span x-text="step === 'forgot' ? 'Account Recovery' : 'Station Access Authentication'"></span>
            </div>
        </div>

        <div class="p-4 sm:p-5 space-y-3 sm:space-y-3.5">
            {{-- Error Alert --}}
            <div x-show="errorMessage" x-cloak class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-[11px] font-semibold text-rose-700 flex items-start gap-2">
                <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                <span x-text="errorMessage"></span>
            </div>

            {{-- Success Alert --}}
            <div x-show="successMessage" x-cloak class="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-[11px] font-semibold text-emerald-800 flex items-start gap-2">
                <i data-lucide="check-circle-2" class="w-3.5 h-3.5 shrink-0 mt-0.5"></i>
                <span x-text="successMessage"></span>
            </div>

            {{-- ============================================================= --}}
            {{-- STEP 1: CREDENTIAL LOGIN FORM                                 --}}
            {{-- ============================================================= --}}
            <form x-show="step === 'login'" @submit.prevent="submitLogin()" class="space-y-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                        Email or Staff Username
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i data-lucide="user" class="w-3.5 h-3.5"></i>
                        </span>
                        <input
                            type="text"
                            x-model="identifier"
                            autocomplete="username"
                            placeholder="Enter username or email"
                            required
                            class="w-full h-9 sm:h-10 pl-9 pr-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none transition"
                        >
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Password</label>
                        <button
                            type="button"
                            @click="step = 'forgot'; errorMessage = ''; successMessage = ''; forgotEmail = identifier"
                            class="text-[11px] font-semibold text-[#1C9A58] hover:underline cursor-pointer"
                        >
                            Forgot Password?
                        </button>
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                        </span>
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            x-model="password"
                            autocomplete="current-password"
                            placeholder="Enter station password"
                            required
                            class="w-full h-9 sm:h-10 pl-9 pr-9 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none transition"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                        >
                            <i x-show="!showPassword" data-lucide="eye" class="w-3.5 h-3.5"></i>
                            <i x-show="showPassword" x-cloak data-lucide="eye-off" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-9 sm:h-10 rounded-xl bg-[#1C9A58] hover:bg-[#158046] active:bg-[#0E6033] text-white font-bold text-xs sm:text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                >
                    <span x-text="loading ? 'Signing in...' : 'Sign In'"></span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </button>
            </form>

            {{-- ============================================================= --}}
            {{-- FORGOT PASSWORD FORM                                          --}}
            {{-- ============================================================= --}}
            <form x-show="step === 'forgot'" x-cloak @submit.prevent="submitForgotPassword()" class="space-y-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">Registered Email</label>
                    <input
                        type="email"
                        x-model="forgotEmail"
                        placeholder="staff@pharmacy.com"
                        required
                        class="w-full h-9 sm:h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none transition"
                    >
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">New Password</label>
                    <input
                        type="password"
                        x-model="newPassword"
                        placeholder="Minimum 4 characters"
                        required
                        class="w-full h-9 sm:h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none transition"
                    >
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">Confirm New Password</label>
                    <input
                        type="password"
                        x-model="confirmPassword"
                        placeholder="Re-enter new password"
                        required
                        class="w-full h-9 sm:h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none transition"
                    >
                </div>
                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-9 sm:h-10 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs sm:text-sm transition cursor-pointer disabled:opacity-60"
                >
                    <span x-text="loading ? 'Resetting...' : 'Reset Station Password'"></span>
                </button>
                <button
                    type="button"
                    @click="step = 'login'; errorMessage = ''; successMessage = ''"
                    class="w-full text-center text-[11px] font-semibold text-slate-500 hover:text-slate-800 cursor-pointer"
                >
                    ← Return to Sign In
                </button>
            </form>
        </div>
    </div>
</body>
</html>
