<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AffiliatePlatformController;
use App\Http\Controllers\Admin\DemoRequestAdminController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\PlatformController;
use App\Http\Controllers\Admin\QuizAdminController;
use App\Http\Controllers\Admin\TenantAdminController;
use App\Http\Controllers\Affiliate\AffiliatePortalController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Clinic\AffiliateAnalyticsController;
use App\Http\Controllers\Clinic\AffiliateCampaignController;
use App\Http\Controllers\Clinic\AffiliateFraudQueueController;
use App\Http\Controllers\Clinic\AffiliateLinkController;
use App\Http\Controllers\Clinic\AffiliatePartnerController;
use App\Http\Controllers\Clinic\AffiliatePayoutController;
use App\Http\Controllers\Clinic\ApiDocumentationController;
use App\Http\Controllers\Clinic\BillingController;
use App\Http\Controllers\Clinic\CampaignAssetUploadController;
use App\Http\Controllers\Clinic\ClinicController;
use App\Http\Controllers\Clinic\IntegrationController;
use App\Http\Controllers\Clinic\TeamController;
use App\Http\Controllers\Clinic\WebhookDeliveryController;
use App\Http\Controllers\ClinicAccessRequestController;
use App\Http\Controllers\Dashboard\AnalyticsController;
use App\Http\Controllers\Dashboard\ClinicalBriefController;
use App\Http\Controllers\Dashboard\ConsultationController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\EvaluationController as DashboardEvaluationController;
use App\Http\Controllers\Dashboard\EvaluationExportController;
use App\Http\Controllers\Dashboard\OnboardingController;
use App\Http\Controllers\Dashboard\PhotoStreamController;
use App\Http\Controllers\Dashboard\SimulationController;
use App\Http\Controllers\Help\HelpController;
use App\Http\Controllers\Intake\AffiliateAttributionController;
use App\Http\Controllers\Intake\AffiliateShortLinkController;
use App\Http\Controllers\Intake\EvaluationController;
use App\Http\Controllers\Intake\IntakeController;
use App\Http\Controllers\Intake\PatientReportController;
use App\Http\Controllers\Intake\PhotoController;
use App\Http\Controllers\Intake\SimulationShareController;
use App\Http\Controllers\Intake\WidgetController;
use App\Http\Controllers\Patient\PatientPortalController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// ─── JavaScript Embed Widget ────────────────────────────────────────────────
// Dynamically generated JS loader for clinics to embed the intake wizard.
Route::get('/widget.js', [WidgetController::class, 'show'])
    ->middleware('throttle:widget-loader')
    ->name('widget.js');

// ─── Public landing ───────────────────────────────────────────────────────────

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::inertia('/legal/privacy', 'legal/privacy')->name('legal.privacy');
Route::inertia('/legal/terms', 'legal/terms')->name('legal.terms');
Route::inertia('/affiliate-program', 'affiliate/program')->name('affiliate.program');
Route::inertia('/affiliate-program/guide', 'affiliate/guide')->name('affiliate.guide');

Route::post('/access-requests', [ClinicAccessRequestController::class, 'store'])
    ->middleware(['throttle:access-requests'])
    ->name('access-requests.store');

// ─── Magic link authentication ────────────────────────────────────────────────
// One-time coordinator login links sent in evaluation notification emails.
// No auth middleware — this IS the authentication step.
// Tenant resolved from subdomain so TenantContext is available.

Route::middleware(['tenant'])->group(function (): void {
    Route::get('/magic/{token}', MagicLinkController::class)
        ->middleware('throttle:magic-link')
        ->name('magic-link.use');
});

// ─── Google OAuth ─────────────────────────────────────────────────────────────

Route::get('/login/google', [SocialiteController::class, 'redirect'])->name('login.google');
Route::get('/login/google/callback', [SocialiteController::class, 'callback'])->name('login.google.callback');

// ─── Clinic dashboard (authenticated staff) ───────────────────────────────────
// 'tenant' runs after 'auth' so TenantMiddleware can fall back to the
// authenticated user's tenant_id when staff access the main domain directly.
//
// Role access summary:
//   All roles          → dashboard, evaluations (view only)
//   Owner/Admin/Coord  → evaluation actions (status, notes), simulation, analytics, webhooks
//   Owner/Admin        → clinic settings, team, integrations, billing
//   Owner/Admin/Coord/Surgeon → clinical brief download

// ── Billing routes — no billing.access gate so expired tenants can upgrade ──
// Owner/admin only (same role restriction as before).
Route::middleware(['auth', 'verified', 'privileged.2fa', 'tenant', 'role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN])])
    ->prefix('clinic')->name('clinic.')
    ->group(function (): void {
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
        Route::get('/billing/success', [BillingController::class, 'success'])->name('billing.success');
    });

// ── All other authenticated clinic routes — gated by active billing ──────────
Route::middleware(['auth', 'verified', 'privileged.2fa', 'tenant', 'billing.access'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Help center — staff handbook rendered in-app ──────────────────────
    Route::get('help', [HelpController::class, 'index'])->name('help.index');
    Route::get('help/{slug}', [HelpController::class, 'show'])->name('help.show');
    Route::post('onboarding/dismiss', [OnboardingController::class, 'dismiss'])->name('onboarding.dismiss');

    // ── Self-serve clinic onboarding wizard & digital BAA — owner & admin ─
    Route::prefix('onboarding')->name('onboarding.')
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN]))
        ->group(function (): void {
            Route::get('/', [OnboardingController::class, 'show'])->name('show');
            Route::patch('/profile', [OnboardingController::class, 'saveProfile'])->name('profile.update');
            Route::patch('/procedures', [OnboardingController::class, 'saveProcedures'])->name('procedures.update');
            Route::post('/baa', [OnboardingController::class, 'executeBaa'])->name('baa.execute');
            Route::post('/baa/retry-document', [OnboardingController::class, 'retryBaaDocument'])->name('baa.retry');
            Route::get('/baa/download', [OnboardingController::class, 'downloadBaa'])->name('baa.download');
            Route::post('/team', [OnboardingController::class, 'inviteTeamMember'])->name('team.store');
            Route::post('/skip', [OnboardingController::class, 'skipToDashboard'])->name('skip');
            Route::post('/complete', [OnboardingController::class, 'complete'])->name('complete');
        });

    // ── Session keepalive (HIPAA inactivity timer) ────────────────────────
    Route::get('keepalive', fn () => response()->noContent())->name('keepalive');

    // ── Local-dev photo streaming (FEATURE_AI_VISION=false only) ─────────
    Route::get('/photos/{hash}', PhotoStreamController::class)->name('photos.stream');

    // ── Analytics — all roles except Surgeon ─────────────────────────────
    Route::get('analytics', [AnalyticsController::class, 'index'])
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_VIEWER]))
        ->name('analytics');

    // ── Evaluations ───────────────────────────────────────────────────────
    Route::prefix('evaluations')->name('evaluations.')->group(function (): void {
        // View — all roles
        Route::get('/', [DashboardEvaluationController::class, 'index'])->name('index');

        // CSV export — must be before /{evaluation} wildcard to avoid being swallowed.
        // Owner, admin, coordinator only (PHI access).
        Route::get('/export', EvaluationExportController::class)
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
            ->name('export');

        Route::get('/{evaluation}', [DashboardEvaluationController::class, 'show'])->name('show');

        // Mutating actions — clinical actors only (owner, admin, coordinator)
        // Policy checks are also applied inside each controller method.
        Route::patch('/{evaluation}/status', [DashboardEvaluationController::class, 'updateStatus'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
            ->name('update-status');

        Route::patch('/{evaluation}/notes', [DashboardEvaluationController::class, 'updateNotes'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
            ->name('update-notes');

        // Clinical brief — owner, admin, coordinator, surgeon (not viewer)
        Route::get('/{evaluation}/brief', [ClinicalBriefController::class, 'download'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_SURGEON]))
            ->name('brief');

        // ── AI Simulation — owner, admin, coordinator, surgeon (not viewer) ──
        Route::post('/{evaluation}/simulation', [SimulationController::class, 'store'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_SURGEON]))
            ->name('simulation.store');

        Route::get('/{evaluation}/simulation', [SimulationController::class, 'show'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_SURGEON]))
            ->name('simulation.show');

        // ── Video Consultations — owner, admin, coordinator, surgeon ──────────
        Route::get('/{evaluation}/consultations', [ConsultationController::class, 'index'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_SURGEON]))
            ->name('consultations.index');

        Route::post('/{evaluation}/consultations', [ConsultationController::class, 'store'])
            ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
            ->name('consultations.store');
    });

    // ── Cancel a consultation (outside {evaluation} prefix — uses consultation id) ──
    Route::delete('/consultations/{consultation}', [ConsultationController::class, 'cancel'])
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
        ->name('consultations.cancel');

    // ── Staff join consultation ──
    Route::get('/consultations/{consultation}/staff-join', [ConsultationController::class, 'staffJoin'])
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR, User::ROLE_SURGEON]))
        ->name('consultations.staff-join');

    // ── Clinic settings, team & integrations — owner and admin only ───────
    Route::prefix('clinic')->name('clinic.')
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN]))
        ->group(function (): void {
            Route::get('/settings', [ClinicController::class, 'edit'])->name('settings.edit');
            Route::patch('/settings', [ClinicController::class, 'update'])->name('settings.update');
            Route::post('/settings/logo', [ClinicController::class, 'uploadLogo'])->name('settings.logo.upload');
            Route::delete('/settings/logo', [ClinicController::class, 'deleteLogo'])->name('settings.logo.delete');
            Route::get('/settings/baa/download', [OnboardingController::class, 'downloadBaa'])->name('settings.baa.download');
            Route::post('/settings/baa/retry', [OnboardingController::class, 'retryBaaDocument'])->name('settings.baa.retry');

            Route::get('/team', [TeamController::class, 'index'])->name('team.index');
            Route::post('/team', [TeamController::class, 'store'])->name('team.store');
            Route::patch('/team/{user}', [TeamController::class, 'update'])->name('team.update');
            Route::delete('/team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');

            Route::get('/api-docs', ApiDocumentationController::class)->name('api-docs');

            Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
            Route::patch('/integrations/webhook', [IntegrationController::class, 'updateWebhook'])->name('integrations.webhook.update');
            Route::post('/integrations/webhook/rotate', [IntegrationController::class, 'rotateSecret'])->name('integrations.webhook.rotate');
            Route::post('/integrations/webhook/test', [IntegrationController::class, 'sendTest'])->name('integrations.webhook.test');
            Route::middleware('affiliate.access')->group(function (): void {
                Route::get('/affiliates/partners', [AffiliatePartnerController::class, 'index'])->name('affiliates.partners.index');
                Route::post('/affiliates/partners', [AffiliatePartnerController::class, 'store'])->name('affiliates.partners.store');
                Route::patch('/affiliates/partners/{affiliatePartner}', [AffiliatePartnerController::class, 'update'])->name('affiliates.partners.update');
                Route::delete('/affiliates/partners/{affiliatePartner}', [AffiliatePartnerController::class, 'destroy'])->name('affiliates.partners.destroy');
                Route::post('/affiliates/partners/{affiliatePartner}/rotate-token', [AffiliatePartnerController::class, 'rotatePortalToken'])->name('affiliates.partners.rotate-token');
                Route::get('/affiliates/campaigns', [AffiliateCampaignController::class, 'index'])->name('affiliates.campaigns.index');
                Route::post('/affiliates/campaigns', [AffiliateCampaignController::class, 'store'])->name('affiliates.campaigns.store');
                Route::post('/affiliates/campaigns/{affiliateCampaign}/assets', [AffiliateCampaignController::class, 'storeAsset'])->name('affiliates.campaigns.assets.store');
                Route::post('/affiliates/campaigns/{affiliateCampaign}/assets/presign', [CampaignAssetUploadController::class, 'presign'])->name('affiliates.campaigns.assets.presign');
                Route::post('/affiliates/campaigns/{affiliateCampaign}/assets/confirm', [CampaignAssetUploadController::class, 'confirm'])->name('affiliates.campaigns.assets.confirm');
                Route::post('/affiliates/campaigns/{affiliateCampaign}/links', [AffiliateLinkController::class, 'store'])->name('affiliates.campaigns.links.store');
                Route::get('/affiliates/payouts', [AffiliatePayoutController::class, 'index'])->name('affiliates.payouts.index');
                Route::patch('/affiliates/payouts/{affiliatePayoutLedger}/review', [AffiliatePayoutController::class, 'review'])->name('affiliates.payouts.review');
                Route::patch('/affiliates/payouts/{affiliatePayoutLedger}/release', [AffiliatePayoutController::class, 'release'])->name('affiliates.payouts.release');
                Route::get('/affiliates/fraud-queue', [AffiliateFraudQueueController::class, 'index'])->name('affiliates.fraud-queue.index');
                Route::patch('/affiliates/fraud-queue/{affiliatePayoutLedger}/clear', [AffiliateFraudQueueController::class, 'clear'])->name('affiliates.fraud-queue.clear');
                Route::patch('/affiliates/fraud-queue/{affiliatePayoutLedger}/reject', [AffiliateFraudQueueController::class, 'reject'])->name('affiliates.fraud-queue.reject');
                Route::get('/affiliates/analytics', [AffiliateAnalyticsController::class, 'index'])->name('affiliates.analytics.index');
            });

            Route::get('/integrations/api-tokens', [IntegrationController::class, 'listTokens'])->name('integrations.api-tokens.index');
            Route::post('/integrations/api-tokens', [IntegrationController::class, 'createToken'])->name('integrations.api-tokens.store');
            Route::delete('/integrations/api-tokens/{apiToken}', [IntegrationController::class, 'revokeToken'])->name('integrations.api-tokens.destroy');
        });

    // ── Webhook delivery log — owner, admin, coordinator (read + retry) ───
    Route::prefix('clinic')->name('clinic.')
        ->middleware('role:'.implode(',', [User::ROLE_OWNER, User::ROLE_ADMIN, User::ROLE_COORDINATOR]))
        ->group(function (): void {
            Route::get('/webhooks', [WebhookDeliveryController::class, 'index'])->name('webhooks.index');
            Route::post('/webhooks/{webhookDelivery}/retry', [WebhookDeliveryController::class, 'retry'])->name('webhooks.retry');
        });
});

// ─── Patient Intake Wizard ────────────────────────────────────────────────────
// Tenant resolved from subdomain (e.g. miamilife.aesthetic-ai.test)
// No auth — patients are not logged in.

Route::middleware(['tenant', 'allow.frames'])->prefix('intake')->name('intake.')->group(function (): void {
    Route::get('/a/{token}', [AffiliateAttributionController::class, 'track'])
        ->middleware('throttle:affiliate.click')
        ->name('affiliate.track');

    // Short social link — distinct path to avoid colliding with /a/{token}.
    Route::get('/s/{code}', [AffiliateShortLinkController::class, 'redirect'])
        ->middleware('throttle:affiliate.click')
        ->name('affiliate.short_link');

    // Inertia page — loads wizard with clinic config + quiz definitions
    Route::get('/', [IntakeController::class, 'show'])->name('show');

    // Success page — shown after evaluation submitted
    Route::get('/success', [IntakeController::class, 'success'])->name('success');

    // Evaluation lifecycle (JSON responses — not Inertia redirects)
    Route::post('/evaluations', [EvaluationController::class, 'store'])
        ->middleware(['throttle:intake.evaluation.create', 'baa.intake', 'plan.limits'])
        ->name('evaluations.store');

    Route::post('/evaluations/{token}/quiz', [EvaluationController::class, 'quiz'])
        ->middleware(['throttle:intake.quiz', 'baa.intake'])
        ->name('evaluations.quiz');

    Route::post('/evaluations/{token}/lead', [EvaluationController::class, 'lead'])
        ->middleware(['throttle:intake.lead', 'baa.intake'])
        ->name('evaluations.lead');

    Route::post('/evaluations/{token}/submit', [EvaluationController::class, 'submit'])
        ->middleware(['throttle:intake.evaluation.submit', 'baa.intake', 'plan.limits'])
        ->name('evaluations.submit');

    // Plan limit exceeded — shown when a clinic's eval cap or subscription has lapsed.
    Route::get('/blocked', [IntakeController::class, 'blocked'])->name('blocked');

    // Photo upload
    Route::post('/evaluations/{token}/photos', [PhotoController::class, 'store'])
        ->middleware(['throttle:intake.photos', 'baa.intake'])
        ->name('evaluations.photos.store');

    // Patient Beauty Roadmap PDF (no auth — gated by evaluation token)
    Route::get('/evaluations/{token}/report', [PatientReportController::class, 'download'])
        ->name('evaluations.report');

    // AI simulation share page (no auth — gated by evaluation secure_token)
    Route::get('/simulations/{token}', [SimulationShareController::class, 'show'])
        ->name('simulation.share');

    // Patient Portal (Status Check & Action Hub)
    Route::get('/portal/{token}', [PatientPortalController::class, 'show'])
        ->name('patient.portal');
});

Route::middleware(['tenant', 'throttle:affiliate.portal'])
    ->prefix('affiliate-portal')->name('affiliate.portal.')
    ->group(function (): void {
        Route::get('/{partner}/{token}', [AffiliatePortalController::class, 'show'])->name('show');
        Route::post('/{partner}/{token}/accept-terms', [AffiliatePortalController::class, 'acceptTerms'])->name('accept-terms');
    });

// ─── Video Consultation — public patient join page ────────────────────────────
// No auth — gated by a UUID token.
// The tenant middleware maps the subdomain so models can load correctly.

Route::get('/consult/{token}', [ConsultationController::class, 'join'])
    ->middleware(['tenant'])
    ->name('consult.join');

// ─── Super-admin panel ────────────────────────────────────────────────────────
// Accessible to platform operators (tenant_id = null users) only.
// No 'tenant' middleware — super-admins don't belong to a clinic.
// Cannot be reached by any tenant user regardless of role.

Route::middleware(['auth', 'super-admin', 'super-admin.2fa'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', [PlatformController::class, 'dashboard'])->name('dashboard');
    Route::get('/audit-log', [PlatformController::class, 'auditLog'])->name('audit-log');

    // ── Global Affiliate Audit ───────────────────────────────────────────
    Route::get('/affiliates', [AffiliatePlatformController::class, 'index'])->name('affiliates.index');

    // ── Demo Requests Inbox ──────────────────────────────────────────────
    Route::get('/demo-requests', [DemoRequestAdminController::class, 'index'])->name('demo-requests.index');
    Route::patch('/demo-requests/{clinicAccessRequest}/status', [DemoRequestAdminController::class, 'updateStatus'])
        ->name('demo-requests.status.update');

    Route::prefix('tenants')->name('tenants.')->group(function (): void {
        Route::get('/', [TenantAdminController::class, 'index'])->name('index');
        Route::get('/create', [TenantAdminController::class, 'create'])->name('create');
        Route::post('/', [TenantAdminController::class, 'store'])->name('store');
        // Note: show/update use string $id so they work with soft-deleted tenants.
        Route::get('/{id}', [TenantAdminController::class, 'show'])->name('show');
        Route::patch('/{id}', [TenantAdminController::class, 'update'])->name('update');
        Route::delete('/{tenant}', [TenantAdminController::class, 'deactivate'])->name('deactivate');
        Route::post('/{id}/restore', [TenantAdminController::class, 'restore'])->name('restore');
        Route::patch('/{id}/features', [TenantAdminController::class, 'updateFeatures'])->name('features.update');
        Route::patch('/{id}/baa', [TenantAdminController::class, 'updateBaa'])->name('baa.update');
        Route::post('/{id}/baa/document', [TenantAdminController::class, 'uploadBaaDocument'])->name('baa.document.store');
        Route::get('/{id}/baa/document', [TenantAdminController::class, 'downloadBaaDocument'])->name('baa.document.show');
        Route::delete('/{id}/baa/document', [TenantAdminController::class, 'deleteBaaDocument'])->name('baa.document.destroy');
        Route::post('/{tenant}/users', [TenantAdminController::class, 'addUser'])->name('users.store');
        Route::post('/{tenant}/users/{user}/resend-invite', [TenantAdminController::class, 'resendInvite'])->name('users.resend');
    });

    // Impersonation — at /admin/users/{user}/impersonate (outside the tenants prefix).
    Route::post('/users/{user}/impersonate', [ImpersonationController::class, 'impersonate'])->name('users.impersonate');

    // ── Quiz editor — global quiz management ──────────────────────────────
    Route::prefix('quizzes')->name('quizzes.')->group(function (): void {
        Route::get('/', [QuizAdminController::class, 'index'])->name('index');
        Route::get('/{procedureSlug}', [QuizAdminController::class, 'show'])->name('show');
        Route::patch('/{procedureSlug}', [QuizAdminController::class, 'update'])->name('update');
        Route::post('/{procedureSlug}/versions/{definitionId}/activate', [QuizAdminController::class, 'activate'])->name('activate');
    });
});

// Stop impersonating — accessible while logged in as a tenant user (no super-admin middleware).
Route::delete('/impersonate', [ImpersonationController::class, 'leave'])
    ->middleware(['auth'])
    ->name('impersonate.leave');

require __DIR__.'/settings.php';
