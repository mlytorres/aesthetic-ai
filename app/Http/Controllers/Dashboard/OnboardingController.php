<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Facades\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Onboarding\ExecuteBaaRequest;
use App\Http\Requests\Onboarding\SaveProceduresRequest;
use App\Http\Requests\Onboarding\SaveProfileRequest;
use App\Jobs\GenerateBaaDocumentJob;
use App\Mail\UserInviteMail;
use App\Models\BaaExecution;
use App\Models\Procedure;
use App\Models\User;
use App\Services\BaaService;
use App\Services\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OnboardingController extends Controller
{
    public function __construct(
        private readonly OnboardingService $onboardingService,
        private readonly BaaService $baaService,
    ) {}

    public function show(Request $request): Response
    {
        $tenant = TenantContext::get();
        $tenant->loadMissing('plan');
        $settings = $tenant->settings ?? [];

        /** @var User $actor */
        $actor = $request->user();

        $steps = $this->onboardingService->stepsForTenant($tenant);
        $validSteps = array_column($steps, 'key');
        $requestedStep = $request->query('step');

        if (is_string($requestedStep) && in_array($requestedStep, $validSteps, true)) {
            $initialStep = $requestedStep;
        } else {
            $firstIncompleteRequired = collect($steps)
                ->first(fn (array $step): bool => ! $step['optional'] && ! $step['done']);
            $initialStep = $firstIncompleteRequired['key'] ?? 'go_live';
        }

        $members = User::where('tenant_id', $tenant->id)
            ->orderBy('role')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'created_at']);

        $availableRoles = collect([
            ['value' => User::ROLE_OWNER, 'label' => 'Owner'],
            ['value' => User::ROLE_ADMIN, 'label' => 'Admin'],
            ['value' => User::ROLE_COORDINATOR, 'label' => 'Coordinator'],
            ['value' => User::ROLE_SURGEON, 'label' => 'Surgeon'],
            ['value' => User::ROLE_VIEWER, 'label' => 'Viewer'],
        ])
            ->when(! $actor->isOwner(), fn ($c) => $c->reject(fn (array $r): bool => $r['value'] === User::ROLE_OWNER))
            ->values();

        return Inertia::render('onboarding/wizard', [
            'clinic' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'theme' => match ($settings['theme'] ?? 'luxury-dark') {
                    'clean-light' => 'luxury-light',
                    default => $settings['theme'] ?? 'luxury-dark',
                },
                'logo_url' => $settings['logo_url'] ?? null,
                'brand_primary' => $settings['brand_primary'] ?? '',
                'locale' => $settings['locale'] ?? 'en',
                'phone' => $settings['phone'] ?? '',
                'booking_url' => $settings['booking_url'] ?? '',
                'procedures_enabled' => $settings['procedures_enabled'] ?? ['rhinoplasty'],
                'lead_capture_position' => $settings['lead_capture_position'] ?? 'end',
                'coordinator_emails' => $settings['coordinator_emails'] ?? [],
            ],
            'availableProcedures' => Procedure::where('active', true)
                ->get(['slug', 'label', 'category'])
                ->map(fn ($p) => ['slug' => $p->slug, 'label' => $p->label, 'category' => $p->category])
                ->values(),
            'maxProcedures' => $tenant->plan?->max_procedures !== null ? (int) $tenant->plan->max_procedures : null,
            'planName' => $tenant->plan?->name ?? 'Starter',
            'baa' => $this->baaService->summaryForTenant($tenant, $actor),
            'baaTemplateHtml' => $this->baaService->renderTemplateHtml($tenant),
            'businessAssociate' => config('baa.business_associate'),
            'teamMembers' => $members,
            'availableRoles' => $availableRoles,
            'goLive' => $this->onboardingService->tenantUrls($tenant),
            'steps' => $steps,
            'initialStep' => $initialStep,
            'currentUser' => [
                'name' => $actor->name,
                'email' => $actor->email,
                'role' => $actor->role,
                'is_owner' => $actor->isOwner(),
                'email_verified' => $actor->hasVerifiedEmail(),
            ],
        ]);
    }

    public function saveProfile(SaveProfileRequest $request): RedirectResponse
    {
        $tenant = TenantContext::get();
        $validated = $request->validated();

        $tenant->update([
            'name' => $validated['name'],
            'settings' => array_merge($tenant->settings ?? [], [
                'theme' => $validated['theme'],
                'brand_primary' => ! empty($validated['brand_primary'] ?? null) ? $validated['brand_primary'] : null,
                'locale' => $validated['locale'],
                'phone' => ! empty($validated['phone'] ?? null) ? $validated['phone'] : null,
                'booking_url' => ! empty($validated['booking_url'] ?? null) ? $validated['booking_url'] : null,
                'onboarding_profile_saved' => true,
            ]),
        ]);

        return back()->with('flash.success', 'Clinic profile saved.');
    }

    public function saveProcedures(SaveProceduresRequest $request): RedirectResponse
    {
        $tenant = TenantContext::get();
        $validated = $request->validated();

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'procedures_enabled' => $validated['procedures_enabled'],
                'lead_capture_position' => $validated['lead_capture_position'],
                'coordinator_emails' => $validated['coordinator_emails'] ?? [],
                'onboarding_procedures_saved' => true,
                'clinic_configured' => true,
            ]),
        ]);

        return back()->with('flash.success', 'Procedures and intake preferences saved.');
    }

    public function executeBaa(ExecuteBaaRequest $request): RedirectResponse
    {
        $tenant = TenantContext::get();

        if ($tenant->hasExecutedBaa()) {
            return back()->with('flash.info', 'A Business Associate Agreement is already executed for this clinic.');
        }

        /** @var User $signer */
        $signer = $request->user();

        $this->baaService->executeDigitalBaa(
            tenant: $tenant,
            signer: $signer,
            validated: $request->validated(),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with(
            'flash.success',
            'HIPAA BAA executed. Patient intake is now unlocked and your countersigned PDF is being generated.',
        );
    }

    public function retryBaaDocument(Request $request): RedirectResponse
    {
        $tenant = TenantContext::get();
        $execution = $tenant->latestBaaExecution()->firstOrFail();

        Gate::authorize('retryDocument', $execution);

        $execution->update([
            'document_status' => BaaExecution::DOC_STATUS_PENDING,
            'document_error' => null,
        ]);

        GenerateBaaDocumentJob::dispatch($tenant->id, $execution->id);

        return back()->with('flash.info', 'Regenerating countersigned BAA PDF...');
    }

    public function downloadBaa(Request $request): StreamedResponse
    {
        $tenant = TenantContext::get();
        /** @var User $actor */
        $actor = $request->user();

        $execution = $tenant->latestBaaExecution()->first();

        if ($execution instanceof BaaExecution) {
            Gate::authorize('download', $execution);
        } else {
            abort_unless($actor->isAdmin(), 403);
        }

        return $this->baaService->downloadDocument($tenant, $execution);
    }

    public function inviteTeamMember(Request $request): RedirectResponse
    {
        $tenant = TenantContext::get();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in([
                User::ROLE_OWNER,
                User::ROLE_ADMIN,
                User::ROLE_COORDINATOR,
                User::ROLE_SURGEON,
                User::ROLE_VIEWER,
            ])],
        ]);

        Gate::authorize('assignRole', [User::class, $validated['role']]);

        $temporaryPassword = Str::password(12, symbols: false);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($temporaryPassword),
            'role' => $validated['role'],
        ]);

        $user->markEmailAsVerified();

        Mail::to($user->email)->send(new UserInviteMail(
            user: $user,
            tenant: $tenant,
            temporaryPassword: $temporaryPassword,
        ));

        return back()->with('flash.success', "{$user->name} added and invitation sent.");
    }

    public function skipToDashboard(): RedirectResponse
    {
        $tenant = TenantContext::get();

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'onboarding_auto_redirect_dismissed' => true,
            ]),
        ]);

        return redirect()->route('dashboard');
    }

    public function complete(): RedirectResponse
    {
        $tenant = TenantContext::get();

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'onboarding_completed_at' => now()->toIso8601String(),
                'onboarding_required' => false,
                'onboarding_auto_redirect_dismissed' => true,
            ]),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('flash.success', 'Onboarding complete! Your clinic is ready.');
    }

    /**
     * Dismiss the onboarding checklist for this tenant.
     *
     * Stores a flag in tenant settings so the checklist no longer renders.
     */
    public function dismiss(): RedirectResponse
    {
        $tenant = TenantContext::get();

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'onboarding_dismissed' => true,
                'onboarding_auto_redirect_dismissed' => true,
            ]),
        ]);

        return back();
    }
}
