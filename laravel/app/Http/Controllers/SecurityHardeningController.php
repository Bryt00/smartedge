<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\PasswordResetMail;
use App\Models\AuditLog;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Security\TotpAuthenticatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SecurityHardeningController extends Controller
{
    public function __construct(
        private readonly TotpAuthenticatorService $totpService
    ) {}

    /**
     * Show Forgot Password request form (/forgot-password).
     */
    public function showForgotPassword(?Request $request = null): InertiaResponse
    {
        return Inertia::render('Auth/ForgotPassword', [
            'pageId' => 'forgot-password',
            'resetStatus' => $request?->session()->get('reset_status'),
            'title' => 'Reset Password | SmartEdge Tech Academy',
        ]);
    }

    /**
     * Issue a signed password reset token & dispatch email link (/forgot-password).
     * Resolves user by institutional email, personal_email, or student index number,
     * and prioritizes delivery to personal_email when present so unprovisioned domain
     * login identifiers still receive recovery links reliably.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:180'],
        ]);

        $identifier = trim((string) $validated['email']);
        $lowerIdentifier = strtolower($identifier);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$lowerIdentifier])->first();

        if (! $user && filter_var($lowerIdentifier, FILTER_VALIDATE_EMAIL)) {
            $user = User::query()
                ->whereRaw('LOWER(personal_email) = ?', [$lowerIdentifier])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->first();
        }

        if (! $user && ! str_contains($identifier, '@')) {
            $studentProfile = StudentProfile::query()
                ->with('user')
                ->whereRaw('UPPER(student_number) = ?', [strtoupper($identifier)])
                ->first();
            $user = $studentProfile?->user;
        }

        if ($user && $user->status === 'active') {
            $rawToken = Str::random(64);
            $tokenHash = hash('sha256', $rawToken);

            // Invalidate previous unused tokens for this user
            DB::table('password_reset_tokens')->where('user_id', $user->id)->delete();

            DB::table('password_reset_tokens')->insert([
                'user_id' => $user->id,
                'token_hash' => $tokenHash,
                'expires_at' => now()->addMinutes(60),
                'used_at' => null,
                'created_at' => now(),
            ]);

            $resetUrl = route('password.reset.form', [
                'token' => $rawToken,
                'email' => $user->email,
            ]);

            $personalEmail = strtolower(trim((string) ($user->personal_email ?? '')));
            $deliveryEmail = ($personalEmail !== '' && filter_var($personalEmail, FILTER_VALIDATE_EMAIL))
                ? $personalEmail
                : $user->email;

            try {
                Mail::to($deliveryEmail, $user->full_name)
                    ->send(new PasswordResetMail($user, $resetUrl, 60));
            } catch (\Throwable $e) {
                report($e);
            }

            AuditLog::record(
                'password_reset_requested',
                'user',
                (string) ($user->uuid ?: $user->id),
                [
                    'account_email' => $user->email,
                    'delivery_email' => $deliveryEmail,
                ],
                $user->id,
                $request
            );
        }

        // Always return generic confirmation to prevent account enumeration
        return back()->with(
            'reset_status',
            'If an active SmartEdge account matches that identifier, a signed password reset link (valid for 60 minutes) has been sent to the registered recovery/personal email on file.'
        );
    }

    /**
     * Show Password Reset form (/reset-password/{token}).
     */
    public function showResetPassword(Request $request, string $token): InertiaResponse
    {
        return Inertia::render('Auth/ResetPassword', [
            'pageId' => 'reset-password',
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'title' => 'Set New Password | SmartEdge Tech Academy',
        ]);
    }

    /**
     * Verify reset token and update user password (/reset-password).
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $email = strtolower(trim((string) $validated['email']));
        $tokenHash = hash('sha256', (string) $validated['token']);

        // Match the token record first and confirm the submitted email matches either the user's institutional email or personal_email
        $record = DB::table('password_reset_tokens')
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->first();

        $user = $record
            ? User::query()
                ->where('id', $record->user_id)
                ->where(static function ($q) use ($email): void {
                    $q->whereRaw('LOWER(email) = ?', [$email])
                        ->orWhereRaw('LOWER(personal_email) = ?', [$email]);
                })
                ->first()
            : null;

        if (! $user || ! $record || now()->greaterThan($record->expires_at)) {
            return back()->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new link.'])->withInput($request->only('email'));
        }

        DB::transaction(function () use ($user, $record, $validated, $request): void {
            DB::table('password_reset_tokens')
                ->where('id', $record->id)
                ->update(['used_at' => now()]);

            $user->forceFill([
                'password_hash' => Hash::make((string) $validated['password']),
                'force_password_change' => false,
                'failed_login_count' => 0,
                'locked_until' => null,
                'password_changed_at' => now(),
            ])->save();

            AuditLog::record(
                'password_reset_completed',
                'user',
                (string) $user->uuid,
                ['email' => $user->email],
                $user->id,
                $request
            );
        });

        return redirect('/login')->with('reset_success', 'Your password has been reset successfully. You may now sign in.');
    }

    /**
     * Show TOTP Two-Factor Authentication Setup & Security Management page (/workspace/security/mfa).
     */
    public function showMfaSetup(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $pendingSecret = (string) $request->session()->get('pending_mfa_secret', '');
        if (! $user->mfa_enabled && $pendingSecret === '') {
            $pendingSecret = $this->totpService->generateSecret(32);
            $request->session()->put('pending_mfa_secret', $pendingSecret);
        }

        $activeSecret = $user->mfa_enabled ? '' : $pendingSecret;
        $otpAuthUri = $user->mfa_enabled ? '' : $this->totpService->getOtpAuthUri($user->email, $activeSecret);
        $qrCodeSvg = $user->mfa_enabled ? '' : $this->totpService->getQrCodeSvg($otpAuthUri);
        $newlyGeneratedBackupCodes = (array) $request->session()->get('newly_generated_backup_codes', []);

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'secretKey' => $activeSecret,
            'otpAuthUri' => $otpAuthUri,
            'qrCodeSvg' => $qrCodeSvg,
            'backupCodes' => $newlyGeneratedBackupCodes,
            'pageId' => 'mfa-setup',
            'activeSidebar' => 'workspace',
            'title' => 'Two-Factor Authentication (TOTP MFA) | SmartEdge Tech Academy',
            'headerTitle' => 'Two-Factor Authentication (2FA / TOTP)',
            'headerSubtitle' => 'Protect your SmartEdge account with RFC 6238 Authenticator App QR enrollment and recovery codes',
        ];

        return Inertia::render('Auth/MfaSetup', $props);
    }

    /**
     * Verify 6-digit TOTP code and activate MFA on the user's account.
     */
    public function enableMfa(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:10'],
        ]);

        $secret = (string) $request->session()->get('pending_mfa_secret', '');
        if ($secret === '') {
            return back()->withErrors(['code' => 'MFA setup session expired. Please refresh and scan the QR code again.']);
        }

        if (! $this->totpService->verifyCode($secret, (string) $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid 6-digit verification code. Ensure your authenticator app clock is synced and try again.']);
        }

        $plainBackupCodes = $this->totpService->generateBackupCodes(8);

        $user->forceFill([
            'mfa_enabled' => true,
            'mfa_secret' => $secret,
            'mfa_backup_codes' => $plainBackupCodes,
            'mfa_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('pending_mfa_secret');
        $request->session()->put('mfa_verified', true);
        $request->session()->put('user', $user->toSessionPayload());
        $request->session()->flash('newly_generated_backup_codes', $plainBackupCodes);

        AuditLog::record(
            'mfa_totp_enabled',
            'user',
            (string) $user->uuid,
            ['email' => $user->email],
            $user->id,
            $request
        );

        return redirect()
            ->route('security.mfa.setup')
            ->with('mfa_success', 'Two-Factor Authentication (TOTP) is now active on your account! Save your recovery backup codes below.');
    }

    /**
     * Disable TOTP MFA (requires current password confirmation).
     */
    public function disableMfa(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $validated['current_password'], $user->password_hash)) {
            return back()->withErrors(['current_password' => 'Incorrect password. Cannot disable Two-Factor Authentication.']);
        }

        $user->forceFill([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_backup_codes' => null,
            'mfa_confirmed_at' => null,
        ])->save();

        $request->session()->put('user', $user->toSessionPayload());

        AuditLog::record(
            'mfa_totp_disabled',
            'user',
            (string) $user->uuid,
            ['email' => $user->email],
            $user->id,
            $request
        );

        return redirect()
            ->route('security.mfa.setup')
            ->with('mfa_success', 'Two-Factor Authentication has been disabled for your account.');
    }

    /**
     * Show the 2FA Challenge screen during login (/mfa-challenge).
     */
    public function showMfaChallenge(Request $request): RedirectResponse|InertiaResponse
    {
        $pendingUserId = $request->session()->get('mfa_pending_user_id');
        if (! $pendingUserId) {
            return redirect('/login');
        }

        return Inertia::render('Auth/MfaChallenge', [
            'pageId' => 'mfa-challenge',
            'title' => 'Two-Factor Verification | SmartEdge Tech Academy',
        ]);
    }

    /**
     * Verify the 6-digit TOTP code or 8-character recovery backup code during sign-in (/mfa-challenge).
     */
    public function verifyMfaChallenge(Request $request): RedirectResponse
    {
        $pendingUserId = $request->session()->get('mfa_pending_user_id');
        $portal = (string) $request->session()->get('mfa_pending_portal', 'management');

        if (! $pendingUserId) {
            return redirect('/login')->withErrors(['email' => 'Your sign-in session expired. Please sign in again.']);
        }

        $failedAttempts = (int) $request->session()->get('mfa_challenge_failures', 0);
        if ($failedAttempts >= 5) {
            $request->session()->forget(['mfa_pending_user_id', 'mfa_pending_portal', 'mfa_challenge_failures']);

            return redirect('/login')->withErrors(['email' => 'Too many failed Two-Factor verification attempts. Please sign in again.']);
        }

        /** @var User|null $user */
        $user = User::query()->find((int) $pendingUserId);
        if (! $user || ! $user->mfa_enabled || ! $user->mfa_secret) {
            return redirect('/login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $inputCode = strtoupper(trim((string) $validated['code']));
        $verified = false;
        $usedBackupCode = false;

        // 1. Check 6-digit TOTP code
        if ($this->totpService->verifyCode((string) $user->mfa_secret, $inputCode)) {
            $verified = true;
        } else {
            // 2. Check one-time recovery backup codes
            $backupCodes = is_array($user->mfa_backup_codes) ? $user->mfa_backup_codes : [];
            if (in_array($inputCode, $backupCodes, true)) {
                $verified = true;
                $usedBackupCode = true;
                $remainingCodes = array_values(array_diff($backupCodes, [$inputCode]));
                $user->mfa_backup_codes = $remainingCodes;
                $user->save();
            }
        }

        if (! $verified) {
            $newFailures = $failedAttempts + 1;
            $request->session()->put('mfa_challenge_failures', $newFailures);

            AuditLog::record(
                'mfa_challenge_failed',
                'user',
                (string) $user->uuid,
                ['email' => $user->email, 'failures' => $newFailures],
                $user->id,
                $request
            );

            if ($newFailures >= 5) {
                $request->session()->forget(['mfa_pending_user_id', 'mfa_pending_portal', 'mfa_challenge_failures']);

                return redirect('/login')->withErrors(['email' => 'Maximum Two-Factor verification attempts exceeded. Session terminated.']);
            }

            return back()->withErrors(['code' => 'Invalid authenticator code or recovery key. Please try again.']);
        }

        // Complete Login Session
        $request->session()->forget(['mfa_pending_user_id', 'mfa_pending_portal', 'mfa_challenge_failures']);
        Auth::login($user);
        $request->session()->regenerate();

        $now = time();
        $request->session()->put('created_at', $now);
        $request->session()->put('last_activity', $now);
        $request->session()->put('mfa_verified', true);
        $request->session()->put('user', $user->toSessionPayload());

        $user->forceFill([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_activity_at' => now(),
        ])->save();

        AuditLog::record(
            'mfa_challenge_passed',
            'user',
            (string) $user->uuid,
            [
                'portal' => $portal,
                'used_backup_code' => $usedBackupCode,
            ],
            $user->id,
            $request
        );

        if ($user->force_password_change) {
            return redirect('/change-password');
        }

        return redirect(app(AuthController::class)->resolveDashboardRedirect($user->primaryRoleSlug()));
    }
}

