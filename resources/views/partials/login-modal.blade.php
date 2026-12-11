@php
    $isAuthenticated = auth()->check();
    $currentUser = auth()->user();
@endphp

{{-- =========================================================================
     STATION LOCK SCREEN / ACCOUNT SWITCHER & FORGOT PASSWORD MODAL
     - Automatically locks screen when guest (!auth()->check())
     - Can also be opened anytime when logged in via $dispatch('open-modal', 'login-modal')
     ========================================================================= --}}
<div
    x-data="{
        isAuthenticated: @js($isAuthenticated),
        open: @js(! $isAuthenticated),
        mode: 'login',
        identifier: '',
        password: '',
        showPassword: false,
        isLoading: false,
        errorMessage: '',

        forgotEmail: '',
        newPassword: '',
        confirmPassword: '',
        showNewPassword: false,
        showConfirmPassword: false,
        isForgotLoading: false,
        forgotSuccess: '',

        openSwitcher() {
            this.mode = 'login';
            this.errorMessage = '';
            this.forgotSuccess = '';
            this.identifier = '';
            this.password = '';
            this.open = true;
            this.$nextTick(() => window.refreshLucideIcons?.());
        },

        closeModal() {
            if (!this.isAuthenticated) return;
            this.open = false;
            this.errorMessage = '';
        },

        async submitLogin() {
            this.errorMessage = '';
            if (!this.identifier.trim()) {
                this.errorMessage = 'Please enter your email or username.';
                return;
            }
            if (!this.password) {
                this.errorMessage = 'Please enter your password.';
                return;
            }

            try {
                this.isLoading = true;
                const res = await window.apiClient.post('/auth/login', {
                    username: this.identifier.trim(),
                    password: this.password,
                });

                const user = res?.data?.user;
                window.abmAlert.toast(`Welcome back, ${user?.name || 'Administrator'}!`, 'success');

                setTimeout(() => {
                    if (user?.role && user.role !== 'Admin') {
                        window.location.href = '{{ route('pos.index') }}';
                    } else {
                        window.location.reload();
                    }
                }, 400);
            } catch (err) {
                const msg = err?.data?.message || err?.message || 'Invalid credentials. Please verify your username and password.';
                this.errorMessage = msg;
                window.abmAlert.error('Sign In Failed', msg);
            } finally {
                this.isLoading = false;
            }
        },

        async submitForgot() {
            this.errorMessage = '';
            this.forgotSuccess = '';

            if (!this.forgotEmail.trim()) {
                this.errorMessage = 'Please enter your registered email or username.';
                return;
            }
            if (!this.newPassword || this.newPassword.length < 4) {
                this.errorMessage = 'New password must be at least 4 characters long.';
                return;
            }
            if (this.newPassword !== this.confirmPassword) {
                this.errorMessage = 'Passwords do not match. Please re-type your new password.';
                return;
            }

            try {
                this.isForgotLoading = true;
                const res = await window.apiClient.post('/auth/forgot-password', {
                    email: this.forgotEmail.trim(),
                    newPassword: this.newPassword,
                });

                this.forgotSuccess = res?.message || 'Password reset successfully! You can now sign in.';
                window.abmAlert.success('Password Reset Complete', 'Your password has been updated. Please sign in.');

                setTimeout(() => {
                    this.identifier = this.forgotEmail.trim();
                    this.password = this.newPassword;
                    this.newPassword = '';
                    this.confirmPassword = '';
                    this.forgotSuccess = '';
                    this.mode = 'login';
                }, 1400);
            } catch (err) {
                const msg = err?.data?.message || err?.message || 'Could not reset password for this account.';
                this.errorMessage = msg;
                window.abmAlert.error('Reset Failed', msg);
            } finally {
                this.isForgotLoading = false;
            }
        }
    }"
    x-on:open-modal.window="if ($event.detail === 'login-modal' || $event.detail?.id === 'login-modal') openSwitcher()"
    x-on:keydown.escape.window="closeModal()"
    x-cloak
    x-show="open"
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-[#07241A]/85 backdrop-blur-md select-none no-print"
>
    {{-- Dismissible backdrop only when user is already authenticated (Switch Account mode) --}}
    <div
        x-show="isAuthenticated"
        @click="closeModal()"
        class="fixed inset-0 cursor-pointer"
        aria-hidden="true"
    ></div>

    <div class="relative z-10 w-full max-w-[calc(100vw-24px)] sm:max-w-[395px] max-h-[90dvh] bg-white rounded-2xl shadow-2xl border border-emerald-900/10 overflow-hidden flex flex-col">
        {{-- Brand Header --}}
        <div class="px-4 sm:px-5 py-3 sm:py-4 bg-gradient-to-br from-[#0F3A2C] via-[#144D3A] to-[#0A291F] text-white text-center relative overflow-hidden shrink-0">
            <div class="absolute -top-12 -right-12 w-28 h-28 bg-[#1C9A58]/20 rounded-full blur-2xl"></div>
            <div class="absolute -bottom-12 -left-12 w-28 h-28 bg-emerald-400/10 rounded-full blur-2xl"></div>

            @if ($isAuthenticated)
                <button
                    type="button"
                    @click="closeModal()"
                    class="absolute top-3 right-3 p-1.5 rounded-lg text-emerald-200 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
                    aria-label="Close switcher"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            @endif

            <div class="w-12 h-12 rounded-xl bg-white p-1.5 mx-auto flex items-center justify-center shadow-md shadow-emerald-950/40 mb-2 ring-1 ring-emerald-300/40 overflow-hidden">
                <img src="{{ asset('images/logo-mark.png') }}?v=3" alt="{{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}" class="w-full h-full object-contain">
            </div>

            <h2 class="text-base sm:text-lg font-extrabold tracking-tight text-white leading-tight">
                {{ $storeSettings->store_name ?? 'Abubakar Medical Store' }}
            </h2>
            <p class="text-[10px] text-[#A3D9BE] font-bold tracking-wider uppercase mt-0.5">
                {{ $storeSettings->tagline ?? 'PHARMACY INVENTORY SYSTEM' }}
            </p>

            <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/10 text-[11px] text-emerald-200 font-semibold border border-white/10">
                <i data-lucide="lock" class="w-3 h-3 text-emerald-400"></i>
                <span x-text="isAuthenticated ? 'Switch Staff Session' : 'Station Access Authentication'"></span>
            </div>
        </div>

        {{-- Dynamic Body --}}
        <div class="p-4 sm:p-5 overflow-y-auto flex-1 flex flex-col justify-between">
            {{-- LOGIN MODE --}}
            <form x-show="mode === 'login'" @submit.prevent="submitLogin()" class="space-y-3">
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-800">
                            Email / Staff Username
                        </label>
                        <span class="text-[10px] text-slate-400 font-semibold">
                            Staff / Admin
                        </span>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            type="text"
                            x-model="identifier"
                            placeholder="e.g. huzaifazafi or huzaifazafi156@gmail.com"
                            autocomplete="username"
                            required
                            class="w-full h-9 pl-9 pr-3 text-xs font-semibold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58] focus:border-[#1C9A58] focus:bg-white transition-all"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-800">
                            Password
                        </label>
                        <button
                            type="button"
                            @click="mode = 'forgot'; errorMessage = ''; forgotSuccess = ''"
                            class="text-[11px] font-bold text-[#1C9A58] hover:text-[#0F3A2C] transition-colors cursor-pointer"
                        >
                            Forgot Password?
                        </button>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            x-ref="loginPasswordInput"
                            :type="showPassword ? 'text' : 'password'"
                            x-model="password"
                            placeholder="Enter station password"
                            autocomplete="current-password"
                            required
                            class="w-full h-9 pl-9 pr-9 text-xs font-semibold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58] focus:border-[#1C9A58] focus:bg-white transition-all"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer transition-colors"
                        >
                            <span x-show="!showPassword"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                            <span x-cloak x-show="showPassword"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                        </button>
                    </div>
                </div>

                {{-- Error Banner --}}
                <div x-cloak x-show="errorMessage" class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-start gap-1.5">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600 shrink-0 mt-0.5"></i>
                    <span x-text="errorMessage"></span>
                </div>

                {{-- Submit Button --}}
                <button
                    type="submit"
                    :disabled="isLoading"
                    class="w-full h-9.5 py-2.5 rounded-lg bg-[#1C9A58] hover:bg-[#0F3A2C] text-white font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <template x-if="isLoading">
                        <span class="flex items-center gap-1.5">
                            <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                            <span>Verifying...</span>
                        </span>
                    </template>
                    <template x-if="!isLoading">
                        <span class="flex items-center gap-1.5">
                            <span>Sign In to Station</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </span>
                    </template>
                </button>
            </form>

            {{-- FORGOT PASSWORD MODE --}}
            <form x-cloak x-show="mode === 'forgot'" @submit.prevent="submitForgot()" class="space-y-2.5">
                <div class="flex items-center gap-1.5 pb-1 border-b border-slate-100">
                    <i data-lucide="key-round" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                    <h3 class="text-xs sm:text-sm font-bold text-black">Reset Account Password</h3>
                </div>
                <p class="text-[11px] text-slate-500 font-medium">
                    Enter your registered email or username to set a new password.
                </p>

                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-0.5">
                        Registered Email or Username
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            type="text"
                            x-model="forgotEmail"
                            placeholder="e.g. huzaifazafi156@gmail.com"
                            required
                            class="w-full h-9 pl-9 pr-3 text-xs font-semibold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58] focus:bg-white transition-all"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-0.5">
                        New Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            :type="showNewPassword ? 'text' : 'password'"
                            x-model="newPassword"
                            placeholder="Enter at least 4 characters"
                            required
                            class="w-full h-9 pl-9 pr-9 text-xs font-semibold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58] focus:bg-white transition-all"
                        />
                        <button
                            type="button"
                            @click="showNewPassword = !showNewPassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                        >
                            <span x-show="!showNewPassword"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                            <span x-cloak x-show="showNewPassword"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-0.5">
                        Confirm New Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            :type="showConfirmPassword ? 'text' : 'password'"
                            x-model="confirmPassword"
                            placeholder="Re-enter new password"
                            required
                            class="w-full h-9 pl-9 pr-9 text-xs font-semibold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58] focus:bg-white transition-all"
                        />
                        <button
                            type="button"
                            @click="showConfirmPassword = !showConfirmPassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer"
                        >
                            <span x-show="!showConfirmPassword"><i data-lucide="eye" class="w-3.5 h-3.5"></i></span>
                            <span x-cloak x-show="showConfirmPassword"><i data-lucide="eye-off" class="w-3.5 h-3.5"></i></span>
                        </button>
                    </div>
                </div>

                <div x-cloak x-show="errorMessage" class="p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-1.5">
                    <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600 shrink-0"></i>
                    <span x-text="errorMessage"></span>
                </div>

                <div x-cloak x-show="forgotSuccess" class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-semibold flex items-center gap-1.5">
                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#1C9A58] shrink-0"></i>
                    <span x-text="forgotSuccess"></span>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                    <button
                        type="submit"
                        :disabled="isForgotLoading"
                        class="flex-1 h-9 px-3 rounded-lg bg-[#1C9A58] hover:bg-[#0F3A2C] text-white font-bold text-xs flex items-center justify-center gap-1 transition-colors cursor-pointer disabled:opacity-50 whitespace-nowrap"
                    >
                        <span x-text="isForgotLoading ? 'Resetting...' : 'Save New Password'"></span>
                    </button>
                    <button
                        type="button"
                        @click="mode = 'login'; errorMessage = ''; forgotSuccess = ''"
                        class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer whitespace-nowrap"
                    >
                        Back to Sign In
                    </button>
                </div>
            </form>

            {{-- Footer Security Badge --}}
            <div class="mt-3.5 pt-2.5 border-t border-slate-100 flex items-center justify-center gap-1.5 text-[11px] text-slate-500 font-semibold">
                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#1C9A58]"></i>
                <span>Secure Encrypted Pharmacy Session</span>
            </div>
        </div>
    </div>
</div>

{{-- =========================================================================
     SELF CHANGE PASSWORD MODAL (Triggered from Header Profile Menu)
     ========================================================================= --}}
@auth
    <div
        x-data="{
            currentPassword: '',
            newPassword: '',
            showCurrent: false,
            showNew: false,
            saving: false,
            async submitOwnPassword() {
                if (!this.newPassword || this.newPassword.length < 4) {
                    window.abmAlert.error('Validation Error', 'New password must be at least 4 characters long.');
                    return;
                }
                try {
                    this.saving = true;
                    await window.apiClient.post('/auth/change-password', {
                        currentPassword: this.currentPassword || undefined,
                        newPassword: this.newPassword,
                    });
                    this.currentPassword = '';
                    this.newPassword = '';
                    window.dispatchEvent(new CustomEvent('close-modal', { detail: 'change-own-password-modal' }));
                    window.abmAlert.toast('Your password has been updated!', 'success');
                } catch (err) {
                    window.abmAlert.error('Update Failed', err?.data?.message || err?.message || 'Could not change password.');
                } finally {
                    this.saving = false;
                }
            }
        }"
    >
        <x-modal id="change-own-password-modal" title="Change My Password" subtitle="Update the login password for your active pharmacy account" size="sm">
            <form @submit.prevent="submitOwnPassword()" class="space-y-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                        Current Password
                    </label>
                    <div class="relative">
                        <input
                            :type="showCurrent ? 'text' : 'password'"
                            x-model="currentPassword"
                            placeholder="Enter current password"
                            class="w-full h-10 pl-3 pr-9 text-xs font-bold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                        />
                        <button type="button" @click="showCurrent = !showCurrent" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-black">
                            <span x-show="!showCurrent"><i data-lucide="eye" class="w-4 h-4"></i></span>
                            <span x-cloak x-show="showCurrent"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-black mb-1.5">
                        New Password <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative">
                        <input
                            :type="showNew ? 'text' : 'password'"
                            x-model="newPassword"
                            placeholder="Minimum 4 characters"
                            required
                            class="w-full h-10 pl-3 pr-9 text-xs font-bold text-black bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1C9A58]"
                        />
                        <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-black">
                            <span x-show="!showNew"><i data-lucide="eye" class="w-4 h-4"></i></span>
                            <span x-cloak x-show="showNew"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                        </button>
                    </div>
                </div>
            </form>

            <x-slot:footer>
                <x-button variant="outline" size="sm" @click="close()">Cancel</x-button>
                <x-button variant="primary" size="sm" icon-left="check-circle-2" ::disabled="saving" @click="submitOwnPassword()">
                    <span x-text="saving ? 'Updating...' : 'Update Password'"></span>
                </x-button>
            </x-slot:footer>
        </x-modal>
    </div>
@endauth
