<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Communications\StoreBroadcastRequest;
use App\Models\BroadcastAnnouncement;
use App\Models\Notification;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Communications\BroadcastService;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CommunicationHubController extends Controller
{
    public function __construct(
        private readonly BroadcastService $broadcastService,
        private readonly SmsGatewayInterface $smsGateway
    ) {}

    /**
     * Display the Communication Hub management workspace (/workspace/communications).
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('communications.view') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized access to the Communication Hub.');
        }

        $broadcasts = BroadcastAnnouncement::query()
            ->with(['author', 'targetProgram', 'acknowledgments'])
            ->orderByDesc('created_at')
            ->paginate(15);

        $programs = Program::query()->orderBy('name')->get();

        $cohorts = StudentProfile::query()
            ->whereNotNull('cohort')
            ->distinct()
            ->pluck('cohort')
            ->sort()
            ->values();

        $totalBroadcasts = BroadcastAnnouncement::query()->count();
        $activeBroadcasts = BroadcastAnnouncement::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();

        $smsTotal = Notification::query()->where('channel', 'sms')->count();
        $smsSent = Notification::query()->where('channel', 'sms')->where('status', 'sent')->count();

        $recentSmsLogs = Notification::query()
            ->with('user')
            ->where('channel', 'sms')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'broadcasts' => $broadcasts,
            'programs' => $programs,
            'cohorts' => $cohorts,
            'totalBroadcasts' => $totalBroadcasts,
            'activeBroadcasts' => $activeBroadcasts,
            'smsTotal' => $smsTotal,
            'smsSent' => $smsSent,
            'recentSmsLogs' => $recentSmsLogs,
            'pageId' => 'communications',
            'activeSidebar' => 'workspace',
            'title' => 'Institutional Communication Hub | SmartEdge Tech Academy',
            'headerTitle' => 'Communication Hub',
            'headerSubtitle' => 'Centralized Sitewide Broadcasts, Cohort Bulletins & SMS Gateway Dispatcher',
        ];

        return Inertia::render('Staff/Communications', $props);
    }

    /**
     * Create and dispatch a new broadcast announcement.
     */
    public function store(StoreBroadcastRequest $request): RedirectResponse
    {
        $announcement = $this->broadcastService->createBroadcast(
            $request->validated(),
            $request->user()
        );

        $reachAudience = ucfirst($announcement->target_audience);

        return redirect()
            ->route('workspace.communications.index')
            ->with('success', "Broadcast announcement '{$announcement->title}' successfully dispatched to {$reachAudience} audience.");
    }

    /**
     * Archive/cancel an active announcement.
     */
    public function destroy(Request $request, BroadcastAnnouncement $broadcast): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('communications.manage') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to archive broadcast announcements.');
        }

        $this->broadcastService->archiveAnnouncement($broadcast, $user);

        return redirect()
            ->route('workspace.communications.index')
            ->with('success', "Broadcast announcement '{$broadcast->title}' has been archived.");
    }

    /**
     * Dispatch a test SMS via configured SMS Gateway driver.
     */
    public function testSms(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('communications.manage') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to dispatch test SMS.');
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:25'],
            'message' => ['required', 'string', 'max:160'],
        ]);

        $result = $this->smsGateway->send($validated['phone'], $validated['message']);

        Notification::query()->create([
            'user_id' => $user->id,
            'channel' => 'sms',
            'subject_name' => 'SMS Gateway Test Probe',
            'message' => $validated['message'],
            'status' => $result['success'] ? 'sent' : 'failed',
            'created_at' => now(),
            'sent_at' => $result['success'] ? now() : null,
        ]);

        if ($result['success']) {
            return redirect()
                ->route('workspace.communications.index')
                ->with('success', "SMS dispatched successfully via driver '{$result['provider']}' (ID: {$result['message_id']}).");
        }

        return redirect()
            ->route('workspace.communications.index')
            ->with('error', "SMS dispatch failed: " . ($result['error'] ?? 'Unknown gateway error'));
    }

    /**
     * Dismiss an announcement for the authenticated user.
     */
    public function dismiss(Request $request, BroadcastAnnouncement $broadcast): RedirectResponse
    {
        $this->broadcastService->dismissAnnouncement($broadcast, $request->user());

        return back()->with('success', 'Announcement dismissed.');
    }
}

