<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Station Sign In — {{ $storeSettings->store_name ?? 'Abu Bakar Medical Store' }}</title>

    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=2">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <script>
        window.ABM_CONFIG = {
            storeName: @js($storeSettings->store_name ?? 'Abu Bakar Medical Store'),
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
            requireVerification: true,
            loading: false,
            errorMessage: '',
            successMessage: '',

            verificationToken: '',
            maskedEmail: '',
            devCode: '',
            otpCode: '',
            secondsLeft: 0,
            countdownTimer: null,

            forgotEmail: '',
            newPassword: '',
            confirmPassword: '',

            startCountdown(seconds) {
                clearInterval(this.countdownTimer);
                this.secondsLeft = Number(seconds) || 600;
                this.countdownTimer = setInterval(() => {
                    if (this.secondsLeft > 0) {
                        this.secondsLeft--;
                    } else {
                        clearInterval(this.countdownTimer);
                    }
                }, 1000);
            },

            get formattedCountdown() {
                const m = Math.floor(this.secondsLeft / 60);
                const s = this.secondsLeft % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            },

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
                        requireVerification: this.requireVerification,
                    });

                    const data = res?.data || {};
                    if (data.requiresVerification) {
                        this.verificationToken = data.verificationToken || '';
                        this.maskedEmail = data.maskedEmail || '';
                        this.devCode = data.devCode || '';
                        this.otpCode = '';
                        this.step = 'verify';
                        this.startCountdown(data.expiresInSeconds || 600);
                        this.successMessage = res?.message || 'Enter the 6-digit verification code to continue.';
                        this.$nextTick(() => this.$refs.otpInput?.focus());
                        return;
                    }

                    window.abmAlert.toast(`Welcome back, ${data.user?.name || 'Staff'}!`, 'success');
                    this.redirectAfterAuth(data.user);
                } catch (err) {
                    this.errorMessage = err?.message || 'Sign in failed. Please check your credentials.';
                } finally {
                    this.loading = false;
                }
            },

            async submitVerification() {
                this.errorMessage = '';
                const cleanCode = String(this.otpCode || '').replace(/\D+/g, '');
                if (cleanCode.length !== 6) {
                    this.errorMessage = 'Please enter the complete 6-digit verification code.';
                    return;
                }

                this.loading = true;
                try {
                    const res = await window.apiClient.post('/auth/verify-login', {
                        verificationToken: this.verificationToken,
                        code: cleanCode,
                    });
                    clearInterval(this.countdownTimer);
                    const user = res?.data?.user;
                    window.abmAlert.toast(`Verified & signed in as ${user?.name || 'Staff'}!`, 'success');
                    this.redirectAfterAuth(user);
                } catch (err) {
                    this.errorMessage = err?.message || 'Verification failed. Please check your code.';
                } finally {
                    this.loading = false;
                }
            },

            async resendCode() {
                if (!this.verificationToken || this.loading) return;
                this.errorMessage = '';
                this.loading = true;
                try {
                    const res = await window.apiClient.post('/auth/resend-verification', {
                        verificationToken: this.verificationToken,
                    });
                    const data = res?.data || {};
                    this.verificationToken = data.verificationToken || this.verificationToken;
                    this.devCode = data.devCode || '';
                    this.otpCode = '';
                    this.startCountdown(data.expiresInSeconds || 600);
                    this.successMessage = 'A fresh 6-digit verification code has been issued.';
                } catch (err) {
                    this.errorMessage = err?.message || 'Unable to resend verification code.';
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
                <img src="{{ asset('images/logo.png') }}" alt="{{ $storeSettings->store_name ?? 'Abu Bakar Medical Store' }}" class="w-full h-full object-contain">
            </div>
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight leading-snug">{{ $storeSettings->store_name ?? 'Abu Bakar Medical Store' }}</h1>
            <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-200/90 mt-0.5">
                {{ $storeSettings->tagline ?? 'PHARMACY INVENTORY & POS SYSTEM' }}
            </p>
            <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 border border-white/15 text-[10.5px] font-semibold text-emerald-100">
                <i data-lucide="lock" class="w-3 h-3"></i>
                <span x-text="step === 'verify' ? 'Step 2 of 2: Login Verification' : (step === 'forgot' ? 'Account Recovery' : 'Station Access Authentication')"></span>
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

                {{-- 2-Step Verification Option --}}
                <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        x-model="requireVerification"
                        class="w-3.5 h-3.5 rounded border-emerald-400 text-[#1C9A58] focus:ring-[#1C9A58] shrink-0"
                    >
                    <div class="text-[11px] leading-tight">
                        <p class="font-bold text-emerald-950">Require 6-Digit Login Verification</p>
                        <p class="text-[10.5px] text-emerald-700 mt-0.5">Verifies your station session with a one-time security code.</p>
                    </div>
                </label>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-9 sm:h-10 rounded-xl bg-[#1C9A58] hover:bg-[#158046] active:bg-[#0E6033] text-white font-bold text-xs sm:text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                >
                    <span x-text="loading ? 'Authenticating...' : 'Continue to Sign In'"></span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </button>
            </form>

            {{-- ============================================================= --}}
            {{-- STEP 2: 6-DIGIT VERIFICATION CODE CHALLENGE                   --}}
            {{-- ============================================================= --}}
            <form x-show="step === 'verify'" x-cloak @submit.prevent="submitVerification()" class="space-y-3">
                <div class="text-center space-y-1">
                    <p class="text-xs sm:text-sm font-bold text-slate-900">Enter 6-Digit Verification Code</p>
                    <p class="text-[11px] text-slate-500">
                        Verification issued for <strong class="text-slate-800" x-text="maskedEmail"></strong>.
                        Expires in <span class="font-mono font-bold text-emerald-700" x-text="formattedCountdown"></span>.
                    </p>
                </div>

                {{-- Local Development Code Helper (only shown when app runs in local environment) --}}
                <template x-if="devCode">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div>
                            <span class="font-semibold text-amber-800">Local Verification Code:</span>
                            <span class="font-mono font-extrabold text-amber-950 tracking-widest ml-1" x-text="devCode"></span>
                        </div>
                        <button
                            type="button"
                            @click="otpCode = devCode"
                            class="px-2 py-0.5 rounded-lg bg-amber-200/80 hover:bg-amber-300 text-amber-950 font-bold text-[10.5px] cursor-pointer"
                        >
                            Fill Code
                        </button>
                    </div>
                </template>

                <div>
                    <input
                        x-ref="otpInput"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        x-model="otpCode"
                        placeholder="000000"
                        required
                        class="w-full h-12 text-center font-mono text-lg sm:text-xl font-extrabold tracking-[0.3em] sm:tracking-[0.4em] pl-[0.3em] sm:pl-[0.4em] rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-slate-900 focus:border-[#1C9A58] focus:ring-2 focus:ring-[#1C9A58]/20 outline-none"
                    >
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full h-9 sm:h-10 rounded-xl bg-[#1C9A58] hover:bg-[#158046] text-white font-bold text-xs sm:text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                >
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span x-text="loading ? 'Verifying...' : 'Verify & Open Station'"></span>
                </button>

                <div class="flex items-center justify-between pt-0.5 text-[11px]">
                    <button
                        type="button"
                        @click="step = 'login'; errorMessage = ''; successMessage = ''; otpCode = ''"
                        class="text-slate-500 hover:text-slate-800 font-semibold cursor-pointer"
                    >
                        ← Back to Login
                    </button>
                    <button
                        type="button"
                        @click="resendCode()"
                        :disabled="loading"
                        class="text-[#1C9A58] hover:underline font-bold cursor-pointer disabled:opacity-50"
                    >
                        Resend Code
                    </button>
                </div>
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

            <div class="pt-2.5 border-t border-slate-100 text-center text-[10.5px] text-slate-400 font-medium flex items-center justify-center gap-1.5 flex-wrap">
                <i data-lucide="shield" class="w-3 h-3 text-emerald-600 shrink-0"></i>
                <span>Encrypted MySQL Session • Brute-Force &amp; OTP Protected</span>
            </div>
        </div>
    </div>
</body>
</html>
