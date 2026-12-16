<?php

declare(strict_types=1);

namespace App\Http\Controllers\Clinic;

use App\Facades\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\Procedure;
use App\Models\User;
use App\Services\BaaService;
use App\Support\ContentSecurityPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClinicController extends Controller
{
    public function edit(Request $request, BaaService $baaService): Response
    {
        $tenant = TenantContext::get();
        $tenant->loadMissing('plan');
        $settings = $tenant->settings ?? [];
        /** @var User $actor */
        $actor = $request->user();

        return Inertia::render('clinic/settings', [
            'clinic' => [
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'theme' => match ($settings['theme'] ?? 'luxury-dark') {
                    'clean-light' => 'luxury-light',
                    default => $settings['theme'] ?? 'luxury-dark',
                },
                'logo_url' => $settings['logo_url'] ?? null,
                'brand_primary' => $settings['brand_primary'] ?? null,
                'brand_font' => $settings['brand_font'] ?? null,
                'from_name' => $settings['from_name'] ?? null,
                'custom_domain' => $settings['custom_domain'] ?? null,
                'locale' => $settings['locale'] ?? 'en',
                'procedures_enabled' => $settings['procedures_enabled'] ?? ['rhinoplasty'],
                'coordinator_emails' => $settings['coordinator_emails'] ?? [],
                'phone' => $settings['phone'] ?? null,
                'booking_url' => $settings['booking_url'] ?? null,
                'lead_capture_position' => $settings['lead_capture_position'] ?? 'end',
                'embed_parent_origins' => $settings['embed_parent_origins'] ?? [],
            ],
            'availableProcedures' => Procedure::where('active', true)
                ->get(['slug', 'label', 'category'])
                ->map(fn ($p) => ['slug' => $p->slug, 'label' => $p->label, 'category' => $p->category])
                ->values(),
            'maxProcedures' => $tenant->plan?->max_procedures !== null ? (int) $tenant->plan->max_procedures : null,
            'baa' => $baaService->summaryForTenant($tenant, $actor),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = TenantContext::get();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'theme' => ['required', Rule::in(['luxury-dark', 'luxury-light', 'clinical'])],
            'brand_primary' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'brand_font' => ['nullable', 'string', 'max:100'],
            'from_name' => ['nullable', 'string', 'max:80'],
            'custom_domain' => ['nullable', 'string', 'max:253', 'regex:/^[a-z0-9]([a-z0-9\-\.]+)?[a-z0-9]$/i'],
            'locale' => ['required', Rule::in(['en', 'es'])],
            'procedures_enabled' => ['required', 'array', 'min:1'],
            'procedures_enabled.*' => ['string', 'exists:procedures,slug'],
            'coordinator_emails' => ['nullable', 'array'],
            'coordinator_emails.*' => ['email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'booking_url' => ['nullable', 'url', 'max:500'],
            'lead_capture_position' => ['required', Rule::in(['beginning', 'end'])],
            'embed_parent_origins' => ['nullable', 'array', 'max:40'],
            'embed_parent_origins.*' => ['nullable', 'string', 'max:512'],
        ]);

        foreach ($validated['embed_parent_origins'] ?? [] as $line) {
            if (! is_string($line) || trim($line) === '') {
                continue;
            }

            if (ContentSecurityPolicy::normalizeParentOrigin($line) === null) {
                throw ValidationException::withMessages([
                    'embed_parent_origins' => __('Each line must be a valid origin (e.g. https://www.yourclinic.com).'),
                ]);
            }
        }

        $embedOrigins = collect($validated['embed_parent_origins'] ?? [])
            ->map(fn (?string $o) => is_string($o) ? ContentSecurityPolicy::normalizeParentOrigin($o) : null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $tenant->update([
            'name' => $validated['name'],
            'settings' => array_merge($tenant->settings ?? [], [
                'theme' => $validated['theme'],
                'brand_primary' => ! empty($validated['brand_primary'] ?? null) ? $validated['brand_primary'] : null,
                'brand_font' => ! empty($validated['brand_font'] ?? null) ? $validated['brand_font'] : null,
                'from_name' => ! empty($validated['from_name'] ?? null) ? $validated['from_name'] : null,
                'custom_domain' => ! empty($validated['custom_domain'] ?? null) ? $validated['custom_domain'] : null,
                'locale' => $validated['locale'],
                'procedures_enabled' => $validated['procedures_enabled'],
                'coordinator_emails' => $validated['coordinator_emails'] ?? [],
                'phone' => ! empty($validated['phone'] ?? null) ? $validated['phone'] : null,
                'booking_url' => ! empty($validated['booking_url'] ?? null) ? $validated['booking_url'] : null,
                'lead_capture_position' => $validated['lead_capture_position'],
                'embed_parent_origins' => $embedOrigins,
                'clinic_configured' => true,
            ]),
        ]);

        return back()->with('flash.success', 'Clinic settings saved.');
    }

    /**
     * Upload or replace the clinic logo.
     * Stored in the public disk so it can be served without a signed URL
     * (logos are not PHI — they're publicly visible on the intake page).
     */
    public function uploadLogo(Request $request): RedirectResponse
    {
        $tenant = TenantContext::get();

        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,webp,svg', 'max:2048'],
        ]);

        // Delete the old logo if one exists.
        $existing = $tenant->settings['logo_path'] ?? null;
        if ($existing) {
            Storage::disk('public')->delete($existing);
        }

        $path = $request->file('logo')->store(
            "logos/{$tenant->id}",
            'public',
        );

        $url = Storage::disk('public')->url($path);

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'logo_url' => $url,
                'logo_path' => $path,
            ]),
        ]);

        return back()->with('flash.success', 'Logo updated.');
    }

    /**
     * Remove the clinic logo and fall back to the wordmark.
     */
    public function deleteLogo(): RedirectResponse
    {
        $tenant = TenantContext::get();

        $path = $tenant->settings['logo_path'] ?? null;
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        $tenant->update([
            'settings' => array_merge($tenant->settings ?? [], [
                'logo_url' => null,
                'logo_path' => null,
            ]),
        ]);

        return back()->with('flash.success', 'Logo removed.');
    }
}
