<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Facades\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\User;
use App\Services\OnboardingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(OnboardingService $onboardingService): Response|RedirectResponse
    {
        $tenant = TenantContext::get();
        $user = Auth::user();

        if ($user instanceof User && $tenant->shouldAutoRedirectToOnboarding($user)) {
            return redirect()->route('onboarding.show');
        }

        // ── Stats ──────────────────────────────────────────────────────────────
        $todayStart = Carbon::today();
        $weekStart = Carbon::now()->startOfWeek();

        $stats = [
            'urgent' => Evaluation::where('priority', 'urgent')
                ->whereNotIn('status', [
                    Evaluation::STATUS_BOOKED,
                    Evaluation::STATUS_NO_SHOW,
                    Evaluation::STATUS_NOT_A_FIT,
                    Evaluation::STATUS_FAILED,
                    Evaluation::STATUS_DRAFT,
                ])
                ->count(),

            'new_today' => Evaluation::where('created_at', '>=', $todayStart)
                ->whereNotIn('status', [Evaluation::STATUS_DRAFT])
                ->count(),

            'pending_review' => Evaluation::whereIn('status', [
                Evaluation::STATUS_COMPLETE,
                Evaluation::STATUS_SUBMITTED,
            ])->count(),

            'booked_this_week' => Evaluation::where('status', Evaluation::STATUS_BOOKED)
                ->where('updated_at', '>=', $weekStart)
                ->count(),
        ];

        // ── Recent evaluations (10 most recent, with patient name) ─────────────
        $recent = Evaluation::with('patient')
            ->whereNotIn('status', [Evaluation::STATUS_DRAFT])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (Evaluation $ev) => [
                'id' => $ev->id,
                'procedure_slug' => $ev->procedure_slug,
                'status' => $ev->status,
                'priority' => $ev->priority,
                'lead_score' => $ev->lead_score,
                'created_at' => $ev->created_at->toIso8601String(),
                // Decrypt patient name for display — null-safe for stub patients
                'patient_name' => $ev->patient?->name_encrypted ?? null,
            ]);

        // ── Trial banner data ──────────────────────────────────────────────────
        // null  → not on trial (free plan or active subscription)
        // 0     → trial has expired (show billing prompt)
        // 1-14  → days remaining (show countdown banner)
        $trialDaysRemaining = null;

        if ($tenant->plan?->slug !== 'free' && $tenant->trial_ends_at !== null) {
            $trialDaysRemaining = max(0, (int) ceil($tenant->trial_ends_at->diffInRealSeconds(now()) / 86400));

            // Once subscribed, suppress the trial banner.
            if ($tenant->stripe_id !== null && $tenant->subscribed('default')) {
                $trialDaysRemaining = null;
            }
        }

        // ── Onboarding progress & BAA banner ──────────────────────────────────
        $actor = $user instanceof User ? $user : null;

        return Inertia::render('dashboard', [
            'clinic_name' => $tenant->name,
            'stats' => $stats,
            'recent_evaluations' => $recent,
            'trial_days_remaining' => $trialDaysRemaining,
            'onboarding' => $onboardingService->dashboardSummary($tenant, $actor),
            'baa_banner' => $onboardingService->baaBanner($tenant, $actor),
        ]);
    }
}
