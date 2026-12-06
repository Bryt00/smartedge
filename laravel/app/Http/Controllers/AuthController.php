<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class AuthController extends Controller
{
    public function showLogin(Request $request): InertiaResponse|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return redirect($this->resolveDashboardRedirect($user->primaryRoleSlug()));
        }

        return $this->renderLoginView(
            $request,
            'central',
            'Institutional Sign In',
            'portal-departments-collage.webp',
            'Accelerated Hands-On Tech Training'
        );
    }

    public function showManagementLogin(Request $request): InertiaResponse|RedirectResponse
    {
        return $this->showLogin($request);
    }

    public function showStudentLogin(Request $request): InertiaResponse|RedirectResponse
    {
        return $this->showLogin($request);
    }

    public function showInstructorLogin(Request $request): InertiaResponse|RedirectResponse
    {
        return $this->showLogin($request);
    }

    public function showChangePassword(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Auth/ChangePassword', [
            'pageId' => 'change-password',
            'activeSidebar' => 'change-password',
            'title' => 'Update Password | SmartEdge Tech Academy',
            'userSession' => $user->toSessionPayload(),
        ]);
    }

    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');
        $portal = $request->validated('portal');
        $ip = (string) ($request->ip() ?? 'unknown');

        try {
            $limit = (int) config('smartedge.security.login_attempt_limit', 5);
            $windowMinutes = (int) config('smartedge.security.login_window_minutes', 15);
            $lockoutThreshold = (int) config('smartedge.security.account_lockout_threshold', 10);
            $lockoutMinutes = (int) config('smartedge.security.account_lockout_minutes', 30);

            $recentFailures = LoginAttempt::query()
                ->where('attempted_identifier', $email)
                ->where('ip_address', $ip)
                ->where('success', false)
                ->where('attempted_at', '>=', now()->subMinutes($windowMinutes))
                ->count();

            if ($recentFailures >= $limit) {
                return $this->authError(
                    $request,
                    'Too many unsuccessful attempts. Try again later or contact support.',
                    429
                );
            }

            /** @var User|null $user */
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if (! $user) {
                // Support signing in via Student Index Number, generated domain email, or personal email
                $student = StudentProfile::query()
                    ->whereRaw('UPPER(student_number) = ?', [strtoupper($email)])
                    ->orWhereRaw('LOWER(email) = ?', [$email])
                    ->orWhereRaw('LOWER(personal_email) = ?', [$email])
                    ->first();
                if ($student && $student->user_id) {
                    $user = User::query()->find($student->user_id);
                } else {
                    $user = User::query()->whereRaw('LOWER(personal_email) = ?', [$email])->first();
                }
            }

            $isLocked = $user && $user->locked_until && $user->locked_until->isFuture();
            $validPassword = $user
                && $user->status === 'active'
                && ! $isLocked
                && Hash::check($password, $user->password_hash);

            LoginAttempt::query()->create([
                'attempted_identifier' => $email,
                'ip_address' => $ip,
                'success' => $validPassword,
                'attempted_at' => now(),
            ]);

            if (! $validPassword || ! $user) {
                if ($user) {
                    $newCount = (int) $user->failed_login_count + 1;
                    $user->failed_login_count = $newCount;
                    if ($newCount >= $lockoutThreshold) {
                        $user->locked_until = now()->addMinutes($lockoutMinutes);
                    }
                    $user->save();
                }

                return $this->authError(
                    $request,
                    'The index number/email or password is incorrect, or the account is unavailable.',
                    401
                );
            }

            if (Hash::needsRehash($user->password_hash)) {
                $user->password_hash = Hash::make($password);
            }

            $primaryRole = $user->primaryRoleSlug();
            if ($primaryRole === 'public' || $user->roleSlugs() === []) {
                return $this->authError($request, 'No portal role is assigned to this account.', 403);
            }

            if ($portal !== 'central') {
                if ($portal === 'student' && $primaryRole !== 'student') {
                    return $this->authError($request, 'Use the portal assigned to your account.', 403);
                }
                if ($portal === 'instructor' && $primaryRole !== 'instructor') {
                    return $this->authError($request, 'Use the portal assigned to your account.', 403);
                }
                if ($portal === 'management' && in_array($primaryRole, ['student', 'instructor'], true)) {
                    return $this->authError($request, 'Use the student or instructor portal assigned to your account.', 403);
                }
            }

            // If TOTP Two-Factor Authentication is enabled, require 2FA challenge before establishing full session
            if ($user->mfa_enabled && ! empty($user->mfa_secret)) {
                $request->session()->put('mfa_pending_user_id', $user->id);
                $request->session()->put('mfa_pending_portal', $portal);

                AuditLog::record('mfa_challenge_initiated', 'user', (string) ($user->uuid ?: $user->id), ['portal' => $portal], (int) $user->id, $request);

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'ok' => true,
                        'mfa_required' => true,
                        'redirect' => 'mfa-challenge',
                    ]);
                }

                return redirect('/mfa-challenge');
            }

            Auth::login($user);
            $request->session()->regenerate();
            $now = time();
            $request->session()->put('created_at', $now);
            $request->session()->put('last_activity', $now);
            $request->session()->put('user', $user->toSessionPayload());

            $user->forceFill([
                'failed_login_count' => 0,
                'locked_until' => null,
                'last_login_at' => now(),
                'last_activity_at' => now(),
            ])->save();

            AuditLog::record('login', 'user', (string) ($user->uuid ?: $user->id), ['portal' => $portal], (int) $user->id, $request);

            $redirect = $user->force_password_change
                ? '/change-password'
                : $this->resolveDashboardRedirect($primaryRole);

            if ($request->header('X-Inertia')) {
                return redirect($redirect);
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => true,
                    'redirect' => ltrim($redirect, '/'),
                    'user' => $user->toSessionPayload(),
                ]);
            }

            return redirect($redirect);
        } catch (Throwable $e) {
            report($e);

            return $this->authError(
                $request,
                'The secure sign-in service is unavailable. Contact the SmartEdge Helpdesk.',
                503
            );
        }
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $request->validated('currentPassword'), $user->password_hash)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => 'The current password is incorrect.'], 401);
            }

            return back()->withErrors(['currentPassword' => 'The current password is incorrect.']);
        }

        $user->forceFill([
            'password_hash' => Hash::make((string) $request->validated('newPassword')),
            'force_password_change' => false,
            'password_changed_at' => now(),
        ])->save();

        $user->studentProfile?->update(['temporary_password' => null]);

        $request->session()->put('user', $user->toSessionPayload());
        AuditLog::record('password_changed', 'user', (string) ($user->uuid ?: $user->id), [], (int) $user->id, $request);

        $targetRedirect = $this->resolveDashboardRedirect($user->primaryRoleSlug());

        if ($request->header('X-Inertia')) {
            return redirect($targetRedirect)
                ->with('success', 'Your password has been successfully updated. Welcome to your SmartEdge workspace!');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => true,
                'redirect' => $targetRedirect,
            ]);
        }

        return redirect($targetRedirect)
            ->with('success', 'Your password has been successfully updated. Welcome to your SmartEdge workspace!');
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user) {
            AuditLog::record('logout', 'user', (string) $user->id, [], (int) $user->id, $request);
        }

        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->header('X-Inertia')) {
            return redirect('/login')
                ->with('success', 'You have been signed out safely.');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => true,
                'redirect' => '/login',
            ]);
        }

        return redirect('/login')
            ->with('success', 'You have been signed out safely.');
    }

    public function csrf(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'token' => csrf_token(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false, 'authenticated' => false], 401);
        }

        return response()->json([
            'ok' => true,
            'authenticated' => true,
            'user' => $user->toSessionPayload(),
            'csrf' => csrf_token(),
        ]);
    }

    public function resolveDashboardRedirect(string $role): string
    {
        return match ($role) {
            'student' => '/student',
            'instructor' => '/instructor',
            'super_admin', 'academy_director' => '/workspace',
            'admissions_leadership' => '/admissions-control',
            'finance' => '/finance',
            'department_lead', 'department_officer' => '/department',
            default => '/dashboard',
        };
    }

    private function renderLoginView(Request $request, string $portalType, string $portalTitle, string $heroPhoto, string $heroHeading): InertiaResponse
    {
        $prefillIdentifier = trim((string) $request->query('index', $request->query('username', '')));

        return Inertia::render('Auth/Login', [
            'pageId' => 'portal-' . $portalType,
            'portalType' => $portalType,
            'portalTitle' => $portalTitle,
            'heroPhoto' => $heroPhoto,
            'heroHeading' => $heroHeading,
            'prefillIdentifier' => $prefillIdentifier !== '' ? $prefillIdentifier : null,
            'title' => $portalTitle . ' Sign In | SmartEdge Tech Academy',
        ]);
    }

    private function authError(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'error' => $message], $status);
        }

        return back()->withErrors(['email' => $message])->withInput($request->only('username', 'email'));
    }
}
