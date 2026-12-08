<?php

namespace App\Http\Controllers\Api\V1;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LoginVerification;
use App\Models\Permission;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Issue Sanctum token, establish Laravel web session, and set HTTP-only cookie.
     */
    protected function sendAuthResponse(Employee $employee, int $statusCode, Request $request, string $message): JsonResponse
    {
        // Establish stateful web session for Blade pages & X-CSRF-TOKEN fetch() requests
        Auth::guard('web')->login($employee);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        // Issue Sanctum API token for Bearer & HTTP-only cookie clients
        $token = $employee->createToken('pharmacy-station')->plainTextToken;

        $cookie = Cookie::make(
            name: 'token',
            value: $token,
            minutes: 60 * 24 * 7, // 7 days
            path: '/',
            domain: null,
            secure: app()->environment('production'),
            httpOnly: true,
            raw: false,
            sameSite: app()->environment('production') ? 'none' : 'lax'
        );

        $employee->load('permissions');

        return ApiResponse::success(
            $message,
            [
                'token' => $token,
                'user' => $employee->toProfileArray(),
            ],
            $statusCode
        )->withCookie($cookie);
    }

    /**
     * POST /api/v1/auth/register
     * Admin only, or open bootstrap if 0 employees exist in MySQL.
     */
    public function register(Request $request): JsonResponse
    {
        $totalEmployees = Employee::query()->count();
        $actor = $request->user('sanctum') ?? Auth::guard('web')->user();

        if ($totalEmployees > 0) {
            if (! $actor instanceof Employee || ! $actor->isActive() || ! $actor->isAdmin()) {
                return ApiResponse::error(
                    'Access Denied: Only an active Administrator can register new employee accounts.',
                    ['Forbidden: Admin role required'],
                    403
                );
            }
        }

        $name = trim((string) $request->input('name', ''));
        $username = strtolower(trim((string) $request->input('username', '')));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $phone = trim((string) $request->input('phone', ''));
        $requestedRole = (string) $request->input('role', PharmacyConstants::USER_ROLES['EMPLOYEE']);

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            return ApiResponse::error(
                'Name, username, email, and password are required fields.',
                ['Missing required registration fields'],
                400
            );
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ApiResponse::error('Please enter a valid email address.', ['Invalid email format'], 400);
        }

        if (strlen($password) < 4) {
            return ApiResponse::error('Password must be at least 4 characters long.', ['Password too short'], 400);
        }

        $role = $totalEmployees === 0
            ? PharmacyConstants::USER_ROLES['ADMIN']
            : (in_array($requestedRole, [PharmacyConstants::USER_ROLES['ADMIN'], PharmacyConstants::USER_ROLES['EMPLOYEE']], true)
                ? $requestedRole
                : PharmacyConstants::USER_ROLES['EMPLOYEE']);

        $existing = Employee::query()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($existing) {
            $duplicateField = $existing->username === $username ? 'Username' : 'Email';
            $dupVal = $duplicateField === 'Username' ? $username : $email;

            return ApiResponse::error(
                "{$duplicateField} is already registered.",
                ["{$duplicateField} '{$dupVal}' already in use"],
                409
            );
        }

        $employee = DB::transaction(function () use ($name, $username, $email, $phone, $password, $role): Employee {
            $emp = Employee::query()->create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => $role,
                'status' => PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'],
            ]);

            Permission::seedDefaultsForEmployee($emp, $emp->role);

            return $emp;
        });

        return $this->sendAuthResponse(
            $employee,
            201,
            $request,
            "Employee account '{$employee->name}' registered successfully"
        );
    }

    /**
     * POST /api/v1/auth/login
     * Authenticates employee by username OR email (case-insensitive).
     */
    public function login(Request $request): JsonResponse
    {
        $identifier = strtolower(trim((string) ($request->input('username') ?? $request->input('email') ?? '')));
        $password = (string) $request->input('password', '');

        if ($identifier === '' || $password === '') {
            return ApiResponse::error(
                'Username and password are required.',
                ['Missing login credentials'],
                400
            );
        }

        $employee = Employee::query()
            ->with('permissions')
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $employee) {
            return ApiResponse::error(
                'Invalid credentials: Username or password incorrect.',
                ['Invalid username or password'],
                401
            );
        }

        if (! $employee->isActive()) {
            return ApiResponse::error(
                'Account suspended: Your employee profile has been deactivated. Please contact your pharmacy administrator.',
                ['Employee status is Inactive'],
                403
            );
        }

        // Check temporary brute-force account lockout
        if ($employee->locked_until && $employee->locked_until->isFuture()) {
            $minutesLeft = max(1, (int) ceil(now()->diffInSeconds($employee->locked_until) / 60));

            return ApiResponse::error(
                "Account temporarily locked due to repeated failed login attempts. Try again in {$minutesLeft} minute(s).",
                ['Account temporarily locked'],
                429
            );
        }

        if (! Hash::check($password, $employee->password)) {
            $attempts = ((int) $employee->failed_login_attempts) + 1;
            $employee->failed_login_attempts = $attempts;
            if ($attempts >= 5) {
                $employee->locked_until = now()->addMinutes(15);
            }
            $employee->save();

            return ApiResponse::error(
                'Invalid credentials: Username or password incorrect.',
                ['Invalid username or password'],
                401
            );
        }

        // Reset lockout counters on valid password
        $employee->failed_login_attempts = 0;
        $employee->locked_until = null;
        $employee->save();

        // Enforce 2-Step Login Verification when enabled on the employee or requested by the login screen
        if ($employee->two_factor_enabled || $request->boolean('requireVerification')) {
            return $this->issueLoginVerification($employee, $request);
        }

        $employee->last_login_at = now();
        $employee->last_login_ip = $request->ip();
        $employee->save();

        return $this->sendAuthResponse($employee, 200, $request, "Welcome back, {$employee->name}");
    }

    /**
     * Issue a 6-digit OTP verification challenge stored in MySQL login_verifications.
     */
    protected function issueLoginVerification(Employee $employee, Request $request): JsonResponse
    {
        // Invalidate any previous unverified challenges for this employee
        LoginVerification::query()
            ->where('employee_id', $employee->id)
            ->whereNull('verified_at')
            ->delete();

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $token = Str::random(64);
        $ttlMinutes = 10;

        LoginVerification::query()->create([
            'employee_id' => $employee->id,
            'token' => $token,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $request->ip(),
        ]);

        Log::info('Pharmacy station login verification code issued', [
            'employee_id' => $employee->employee_id,
            'email' => $employee->email,
            'ip' => $request->ip(),
        ]);

        $payload = [
            'requiresVerification' => true,
            'verificationToken' => $token,
            'maskedEmail' => $this->maskEmail((string) $employee->email),
            'expiresInSeconds' => $ttlMinutes * 60,
        ];

        // Expose code in local/testing environments so XAMPP users without SMTP can verify seamlessly
        if (app()->environment(['local', 'testing'])) {
            $payload['devCode'] = $plainCode;
        }

        return ApiResponse::success(
            'Verification code sent. Please enter the 6-digit code to complete sign-in.',
            $payload,
            200
        );
    }

    /**
     * POST /api/v1/auth/verify-login
     * Complete 2-step login authentication by verifying the 6-digit OTP code.
     */
    public function verifyLogin(Request $request): JsonResponse
    {
        $token = trim((string) $request->input('verificationToken', ''));
        $code = preg_replace('/\D+/', '', (string) $request->input('code', ''));

        if ($token === '' || strlen($code) !== 6) {
            return ApiResponse::error(
                'Please enter the 6-digit verification code.',
                ['Invalid verification payload'],
                422
            );
        }

        $verification = LoginVerification::query()
            ->with('employee.permissions')
            ->where('token', $token)
            ->first();

        if (! $verification || $verification->isVerified()) {
            return ApiResponse::error(
                'Verification session is invalid or has already been used. Please sign in again.',
                ['Invalid verification token'],
                401
            );
        }

        if ($verification->isExpired()) {
            return ApiResponse::error(
                'Verification code has expired. Please request a new code.',
                ['Verification code expired'],
                410
            );
        }

        if ($verification->attempts >= 5) {
            return ApiResponse::error(
                'Too many invalid verification attempts. Please sign in again to request a new code.',
                ['Max verification attempts exceeded'],
                429
            );
        }

        if (! Hash::check($code, $verification->code_hash)) {
            $verification->increment('attempts');

            return ApiResponse::error(
                'Incorrect verification code. Please check the 6-digit code and try again.',
                ['Incorrect verification code'],
                401
            );
        }

        $employee = $verification->employee;
        if (! $employee instanceof Employee || ! $employee->isActive()) {
            return ApiResponse::error(
                'Account is inactive or unavailable.',
                ['Account inactive'],
                403
            );
        }

        $verification->verified_at = now();
        $verification->save();

        if (! $employee->email_verified_at) {
            $employee->email_verified_at = now();
        }
        $employee->last_login_at = now();
        $employee->last_login_ip = $request->ip();
        $employee->save();

        return $this->sendAuthResponse($employee, 200, $request, "Verified & signed in as {$employee->name}");
    }

    /**
     * POST /api/v1/auth/resend-verification
     * Regenerate a fresh 6-digit OTP for an active unverified verification token.
     */
    public function resendVerification(Request $request): JsonResponse
    {
        $token = trim((string) $request->input('verificationToken', ''));
        if ($token === '') {
            return ApiResponse::error('Verification token is required.', ['Missing token'], 422);
        }

        $verification = LoginVerification::query()
            ->with('employee')
            ->where('token', $token)
            ->whereNull('verified_at')
            ->first();

        if (! $verification || ! $verification->employee instanceof Employee || ! $verification->employee->isActive()) {
            return ApiResponse::error(
                'Verification session not found. Please sign in again.',
                ['Invalid verification session'],
                404
            );
        }

        return $this->issueLoginVerification($verification->employee, $request);
    }

    protected function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $visible = substr($local, 0, min(2, strlen($local)));

        return $visible.str_repeat('*', max(2, strlen($local) - strlen($visible))).'@'.$domain;
    }

    /**
     * POST /api/v1/auth/logout
     * Invalidates web session, revokes active Sanctum token, and clears HTTP-only cookie.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? Auth::guard('web')->user();

        if ($user instanceof Employee) {
            $accessToken = $user->currentAccessToken();
            if ($accessToken instanceof PersonalAccessToken) {
                $accessToken->delete();
            }
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $expiredCookie = Cookie::forget('token');

        return ApiResponse::success('Logged out successfully', (object) [])->withCookie($expiredCookie);
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var Employee $employee */
        $employee = $request->user() ?? Auth::user();
        $employee->load('permissions');

        return ApiResponse::success('Profile retrieved successfully', $employee->toProfileArray());
    }

    /**
     * POST /api/v1/auth/verify-password
     * CRITICAL: Strictly verifies the currently logged-in employee's own password for POS checkout.
     * Never trusts any client-supplied employeeId.
     */
    public function verifyPassword(Request $request): JsonResponse
    {
        $password = (string) $request->input('password', '');

        if ($password === '') {
            return ApiResponse::error(
                'Password is required to verify checkout authorization.',
                ['Password field is empty'],
                400
            );
        }

        $sessionUser = $request->user() ?? Auth::user();
        if (! $sessionUser instanceof Employee) {
            return ApiResponse::error('Authenticated employee session not found.', ['User not found'], 401);
        }

        // Re-fetch fresh record from MySQL to guarantee up-to-date status & password hash
        $employee = Employee::query()->find($sessionUser->id);
        if (! $employee) {
            return ApiResponse::error('Authenticated employee session not found.', ['User not found'], 401);
        }

        if (! $employee->isActive()) {
            return ApiResponse::error(
                'Employee account is inactive. Inactive employees cannot authorize checkout.',
                ['Account is inactive'],
                403
            );
        }

        if (! Hash::check($password, $employee->password)) {
            return ApiResponse::error(
                'Employee Verification Failed: Incorrect password entered. Sale aborted and stock has NOT been deducted.',
                ['Incorrect password'],
                401
            );
        }

        return ApiResponse::success('Employee authorization verified successfully', [
            'verified' => true,
            'employeeId' => $employee->id,
            'employeeCode' => $employee->employee_id,
            'name' => $employee->name,
            'username' => $employee->username,
            'role' => $employee->role,
        ]);
    }

    /**
     * POST /api/v1/auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $newPassword = (string) $request->input('newPassword', '');
        $currentPassword = $request->input('currentPassword');

        if (strlen($newPassword) < 4) {
            return ApiResponse::error(
                'New password must be at least 4 characters long.',
                ['Password too short'],
                400
            );
        }

        /** @var Employee $sessionUser */
        $sessionUser = $request->user() ?? Auth::user();
        $employee = Employee::query()->findOrFail($sessionUser->id);

        if ($currentPassword !== null && $currentPassword !== '') {
            if (! Hash::check((string) $currentPassword, $employee->password)) {
                return ApiResponse::error('Current password incorrect.', ['Invalid current password'], 400);
            }
        }

        $employee->password = $newPassword;
        $employee->save();

        return ApiResponse::success('Password updated successfully', (object) []);
    }

    /**
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $lookup = strtolower(trim((string) ($request->input('email') ?? $request->input('username') ?? '')));
        $newPassword = $request->input('newPassword');

        if ($lookup === '') {
            return ApiResponse::error(
                'Please provide your registered email or username.',
                ['Missing identifier'],
                400
            );
        }

        $employee = Employee::query()
            ->where('email', $lookup)
            ->orWhere('username', $lookup)
            ->first();

        if (! $employee) {
            return ApiResponse::error(
                'No account found with this email or username.',
                ['User not found'],
                404
            );
        }

        if (! $employee->isActive()) {
            return ApiResponse::error(
                'This account is deactivated. Please contact your administrator.',
                ['Account inactive'],
                403
            );
        }

        if ($newPassword === null || $newPassword === '') {
            return ApiResponse::success(
                "Account verified for {$employee->name}. Please enter your new password to proceed.",
                [
                    'verified' => true,
                    'email' => $employee->email,
                    'name' => $employee->name,
                ]
            );
        }

        if (strlen((string) $newPassword) < 4) {
            return ApiResponse::error(
                'New password must be at least 4 characters long.',
                ['Password too short'],
                400
            );
        }

        $employee->password = (string) $newPassword;
        $employee->save();

        return ApiResponse::success(
            "Password reset successfully for {$employee->name}. You can now sign in with your new password.",
            ['reset' => true]
        );
    }

    /**
     * GET /api/v1/auth/demo-accounts
     */
    public function demoAccounts(): JsonResponse
    {
        $employees = Employee::query()
            ->where('status', PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'])
            ->orderBy('role', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $formatted = $employees->map(fn (Employee $emp) => [
            '_id' => $emp->id,
            'id' => $emp->id,
            'employeeId' => $emp->employee_id ?: sprintf('EMP-%03d', $emp->id),
            'name' => $emp->name,
            'username' => $emp->username,
            'email' => $emp->email,
            'phone' => $emp->phone ?? '',
            'role' => $emp->role,
            'status' => $emp->status,
            'createdAt' => $emp->created_at?->toIso8601String(),
        ])->values()->all();

        return ApiResponse::success('Demo accounts retrieved', $formatted);
    }

    /**
     * PUT /api/v1/auth/preferences
     * Persist UI preferences (such as sidebarCollapsed) in MySQL instead of browser localStorage.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $employee = $request->user() ?? Auth::user();
        if (! $employee instanceof Employee) {
            return ApiResponse::error('Authenticated employee session not found.', ['Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'sidebarCollapsed' => ['required', 'boolean'],
        ]);

        $employee->sidebar_collapsed = (bool) $validated['sidebarCollapsed'];
        $employee->save();

        return ApiResponse::success('Preferences updated successfully', [
            'sidebarCollapsed' => (bool) $employee->sidebar_collapsed,
        ]);
    }
}
