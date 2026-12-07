<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Department;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use App\Services\Communications\BroadcastService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? $user->toSessionPayload() : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success')
                    ?: $request->session()->get('application_success')
                    ?: $request->session()->get('ticket_success')
                    ?: $request->session()->get('onboarding_success')
                    ?: $request->session()->get('payment_success')
                    ?: $request->session()->get('timetable_success')
                    ?: $request->session()->get('instructor_success')
                    ?: $request->session()->get('finance_success')
                    ?: $request->session()->get('lms_success')
                    ?: $request->session()->get('notification_success')
                    ?: $request->session()->get('mfa_success')
                    ?: $request->session()->get('reupload_success')
                    ?: $request->session()->get('reset_success')
                    ?: $request->session()->get('contact_success'),
                'error' => fn () => $request->session()->get('error'),
                'reference' => fn () => $request->session()->get('application_reference'),
                'provisioned_credentials' => fn () => $request->session()->get('provisioned_credentials'),
            ],
            'announcements' => fn () => $user
                ? app(BroadcastService::class)->getActiveAnnouncementsForUser($user)
                : collect(),
            'unreadNotificationsCount' => fn () => $user
                ? (int) Notification::query()->where('user_id', $user->id)->where('status', '!=', 'read')->count()
                : 0,
            'recentNotifications' => fn () => $user
                ? Notification::query()
                    ->where('user_id', $user->id)
                    ->orderByDesc('created_at')
                    ->limit(6)
                    ->get()
                    ->map(fn (Notification $n) => [
                        'id' => $n->id,
                        'subject_name' => $n->subject_name,
                        'message' => $n->message,
                        'status' => $n->status,
                        'created_at' => $n->created_at?->diffForHumans() ?? 'Recently',
                    ])->all()
                : [],
            'siteContact' => fn () => Setting::getContact(),
            'publicSettings' => fn () => Setting::getPublicSettings(),
            'demoMode' => fn () => (bool) config('smartedge.security.demo_accounts_enabled', false),
        ];
    }
}
