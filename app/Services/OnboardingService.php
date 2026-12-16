<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;

/**
 * Computes onboarding step progress, dashboard banners, and Go-Live embed URLs
 * for self-serve clinic onboarding.
 */
class OnboardingService
{
    /**
     * Build the clinic's subdomain intake URL and default embed snippet.
     *
     * @return array<string, string>
     */
    public function tenantUrls(Tenant $tenant): array
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $parsed = parse_url($appUrl);
        $scheme = $parsed['scheme'] ?? 'https';
        $host = $parsed['host'] ?? 'aesthetic-ai.test';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        $tenantDomain = "{$scheme}://{$tenant->slug}.{$host}{$port}";
        $intakeUrl = "{$tenantDomain}/intake";
        $widgetUrl = "{$appUrl}/widget/v1/loader.js";

        $settings = $tenant->settings ?? [];
        $theme = match ($settings['theme'] ?? 'luxury-dark') {
            'clean-light' => 'luxury-light',
            default => (string) ($settings['theme'] ?? 'luxury-dark'),
        };
        $brandPrimary = (string) ($settings['brand_primary'] ?? '#0E9E8E');
        $brandFont = str_replace('"', "'", (string) ($settings['brand_font'] ?? 'system-ui, sans-serif'));
        $locale = (string) ($settings['locale'] ?? 'en');

        $embedSnippet = implode("\n", [
            '<!-- SymetriHealth Widget -->',
            '<script',
            "  src=\"{$widgetUrl}\"",
            "  data-clinic-id=\"{$tenant->id}\"",
            "  data-domain=\"{$tenantDomain}\"",
            '  data-render-mode="inline"',
            '  data-hide-header="false"',
            "  data-theme=\"{$theme}\"",
            "  data-primary-color=\"{$brandPrimary}\"",
            "  data-font-family=\"{$brandFont}\"",
            "  data-language=\"{$locale}\"",
            '  async',
            '></script>',
        ]);

        return [
            'tenant_domain' => $tenantDomain,
            'intake_url' => $intakeUrl,
            'widget_url' => $widgetUrl,
            'embed_snippet' => $embedSnippet,
        ];
    }

    /**
     * Ordered 5-step onboarding state for the wizard and dashboard progress card.
     *
     * @return array<int, array<string, mixed>>
     */
    public function stepsForTenant(Tenant $tenant): array
    {
        $settings = $tenant->settings ?? [];
        $configured = (bool) ($settings['clinic_configured'] ?? false);

        $profileDone = (bool) ($settings['onboarding_profile_saved'] ?? $configured);
        $proceduresDone = (bool) ($settings['onboarding_procedures_saved'] ?? $configured);
        $baaDone = $tenant->hasExecutedBaa();
        $teamDone = $tenant->users()
            ->where('role', '!=', User::ROLE_OWNER)
            ->exists();
        $goLiveDone = $tenant->isOnboardingFinished();

        return [
            [
                'key' => 'profile',
                'label' => 'Clinic Profile & Branding',
                'description' => 'Name, logo, theme, and contact details',
                'done' => $profileDone,
                'optional' => false,
                'href' => route('onboarding.show', ['step' => 'profile'], false),
            ],
            [
                'key' => 'procedures',
                'label' => 'Procedures & Intake',
                'description' => 'Active procedures and coordinator alerts',
                'done' => $proceduresDone,
                'optional' => false,
                'href' => route('onboarding.show', ['step' => 'procedures'], false),
            ],
            [
                'key' => 'baa',
                'label' => 'Digital HIPAA BAA',
                'description' => 'Execute Business Associate Agreement',
                'done' => $baaDone,
                'optional' => false,
                'href' => route('onboarding.show', ['step' => 'baa'], false),
            ],
            [
                'key' => 'team',
                'label' => 'Invite Your Team',
                'description' => 'Add coordinators or surgeons',
                'done' => $teamDone,
                'optional' => true,
                'href' => route('onboarding.show', ['step' => 'team'], false),
            ],
            [
                'key' => 'go_live',
                'label' => 'Go Live',
                'description' => 'Copy intake link and embed widget',
                'done' => $goLiveDone,
                'optional' => false,
                'href' => route('onboarding.show', ['step' => 'go_live'], false),
            ],
        ];
    }

    /**
     * Unified Setup Progress card data for the clinic dashboard.
     *
     * @return array<string, mixed>|null
     */
    public function dashboardSummary(Tenant $tenant, ?User $user): ?array
    {
        if (! $user instanceof User || ! $user->isAdmin()) {
            return null;
        }

        $settings = $tenant->settings ?? [];
        $dismissed = (bool) ($settings['onboarding_dismissed'] ?? false);

        if ($dismissed && $tenant->hasExecutedBaa() && $tenant->isClinicConfigured()) {
            return null;
        }

        if ($tenant->isOnboardingFinished() && $tenant->hasExecutedBaa() && $tenant->isClinicConfigured()) {
            return null;
        }

        $steps = $this->stepsForTenant($tenant);
        $requiredSteps = array_values(array_filter($steps, fn (array $step): bool => ! $step['optional']));
        $completedRequired = count(array_filter($requiredSteps, fn (array $step): bool => $step['done']));

        return [
            'completed_required' => $completedRequired,
            'total_required' => count($requiredSteps),
            'is_live' => $tenant->hasExecutedBaa(),
            'can_dismiss' => $tenant->hasExecutedBaa() && $tenant->isClinicConfigured(),
            'wizard_url' => route('onboarding.show', [], false),
            'steps' => $steps,
        ];
    }

    /**
     * Non-blocking dashboard banner when patient intake is gated on an unsigned BAA.
     *
     * @return array<string, mixed>|null
     */
    public function baaBanner(Tenant $tenant, ?User $user): ?array
    {
        if (! config('security.require_baa_for_intake_submissions', true)) {
            return null;
        }

        if ($tenant->hasExecutedBaa()) {
            return null;
        }

        $isOwner = $user instanceof User && $user->isOwner();
        $isAdmin = $user instanceof User && $user->isAdmin();

        return [
            'can_sign' => $isOwner && $user->hasVerifiedEmail(),
            'is_owner' => $isOwner,
            'is_admin' => $isAdmin,
            'action_url' => route('onboarding.show', ['step' => 'baa'], false),
        ];
    }
}
