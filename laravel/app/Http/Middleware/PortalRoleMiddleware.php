<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PortalRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => 'Authentication required.'], 401);
            }

            return redirect($this->resolveLoginRedirect($request, 'login-required'));
        }

        $now = time();
        $idleTimeout = (int) config('smartedge.security.idle_timeout_seconds', 21600);
        $absoluteTimeout = (int) config('smartedge.security.absolute_timeout_seconds', 43200);

        $createdAt = (int) $request->session()->get('created_at', $now);
        $lastActivity = (int) $request->session()->get('last_activity', $now);

        if (($now - $lastActivity > $idleTimeout) || ($now - $createdAt > $absoluteTimeout)) {
            $userBeforeLogout = $user;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => 'Session expired. Please sign in again.'], 401);
            }

            return redirect($this->resolveLoginRedirect($request, 'session-expired', $userBeforeLogout));
        }

        $request->session()->put('created_at', $createdAt);
        $request->session()->put('last_activity', $now);

        $passwordExemptRoutes = [
            'change-password',
            'change-password.php',
            'api/change-password',
            'api/change-password.php',
            'api/logout',
            'api/logout.php',
            'api/me',
            'api/me.php',
            'api/csrf',
            'api/csrf.php',
            'logout',
        ];

        $isPasswordExempt = false;
        foreach ($passwordExemptRoutes as $pattern) {
            if ($request->is($pattern)) {
                $isPasswordExempt = true;
                break;
            }
        }

        if ($user->force_password_change && ! $isPasswordExempt) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'error' => 'A password change is required before continuing.',
                    'redirect' => '/change-password',
                ], 428);
            }

            return redirect('/change-password');
        }

        if ($roles !== [] && ! $user->hasAnyRole($roles)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['ok' => false, 'error' => 'You are not authorized for this area.'], 403);
            }

            $fallback = match ($user->primaryRoleSlug()) {
                'instructor' => '/instructor',
                'student' => '/student',
                default => '/workspace',
            };

            return redirect($fallback)->with('error', 'You do not have administrative clearance to access that department workflow area.');
        }

        $lastDbTouch = (int) $request->session()->get('db_activity_touch', 0);
        if ($now - $lastDbTouch > (int) config('smartedge.security.activity_touch_interval_seconds', 300)) {
            try {
                $user->forceFill(['last_activity_at' => now()])->saveQuietly();
                $request->session()->put('db_activity_touch', $now);
            } catch (Throwable $e) {
                report($e);
            }
        }

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function resolveLoginRedirect(Request $request, string $reason, ?User $user = null): string
    {
        $role = $user?->primaryRoleSlug();
        if ($request->is('student*') || $role === 'student') {
            return "/portal-student?reason={$reason}";
        }
        if ($request->is('instructor*') || $role === 'instructor') {
            return "/portal-instructor?reason={$reason}";
        }

        return "/portal-management?reason={$reason}";
    }
}
