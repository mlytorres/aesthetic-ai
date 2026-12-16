<?php

declare(strict_types=1);

use App\Mail\UserInviteMail;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Database\Seeders\ProcedureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('newly self-registered clinic owner is auto-redirected from dashboard to onboarding wizard', function (): void {
    Notification::fake();
    Plan::factory()->create(['slug' => 'starter', 'max_procedures' => 1]);

    $this->post('/register', [
        'clinic_name' => 'Radiance Plastic Surgery',
        'slug' => 'radiance-ps',
        'name' => 'Dr. Elena Cruz',
        'email' => 'elena@radianceps.com',
        'password' => 'secret123!A',
        'password_confirmation' => 'secret123!A',
    ])->assertRedirect();

    $tenant = Tenant::where('slug', 'radiance-ps')->firstOrFail();
    $owner = User::where('email', 'elena@radianceps.com')->firstOrFail();
    $owner->markEmailAsVerified();

    app(TenantContext::class)->set($tenant);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertRedirect(route('onboarding.show'));
});

test('existing or factory clinics without onboarding_required stay on dashboard and see non-blocking BAA banner', function (): void {
    config(['security.require_baa_for_intake_submissions' => true]);

    $tenant = Tenant::factory()->create([
        'settings' => [],
        'baa_signed_at' => null,
    ]);
    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => User::ROLE_OWNER,
    ]);

    app(TenantContext::class)->set($tenant);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('baa_banner.can_sign', true)
            ->where('onboarding.is_live', false));
});

test('skipping onboarding stops auto-redirect while keeping setup progress card on dashboard', function (): void {
    $tenant = Tenant::factory()->create([
        'settings' => ['onboarding_required' => true],
    ]);
    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => User::ROLE_OWNER,
    ]);

    app(TenantContext::class)->set($tenant);

    $this->actingAs($owner)
        ->post(route('onboarding.skip'))
        ->assertRedirect(route('dashboard'));

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('onboarding.completed_required', 0)
            ->where('onboarding.total_required', 4));
});

test('only owner and admin can access onboarding wizard while coordinator, surgeon, and viewer are forbidden', function (): void {
    $tenant = Tenant::factory()->create();
    app(TenantContext::class)->set($tenant);

    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);
    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_ADMIN]);

    $this->actingAs($owner)->get(route('onboarding.show'))->assertOk();
    $this->actingAs($admin)->get(route('onboarding.show'))->assertOk();

    foreach ([User::ROLE_COORDINATOR, User::ROLE_SURGEON, User::ROLE_VIEWER] as $role) {
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => $role]);
        $this->actingAs($staff)->get(route('onboarding.show'))->assertForbidden();
    }
});

test('saving profile step updates clinic branding and marks profile step complete', function (): void {
    $tenant = Tenant::factory()->create(['settings' => ['onboarding_required' => true]]);
    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_ADMIN]);
    app(TenantContext::class)->set($tenant);

    $this->actingAs($admin)
        ->patch(route('onboarding.profile.update'), [
            'name' => 'Miami Luxury Aesthetics',
            'theme' => 'luxury-dark',
            'brand_primary' => '#C9A84C',
            'locale' => 'es',
            'phone' => '+1 (305) 555-0199',
            'booking_url' => 'https://calendly.com/miami-luxury',
        ])
        ->assertRedirect();

    $tenant->refresh();

    expect($tenant->name)->toBe('Miami Luxury Aesthetics')
        ->and($tenant->settings['theme'])->toBe('luxury-dark')
        ->and($tenant->settings['brand_primary'])->toBe('#C9A84C')
        ->and($tenant->settings['locale'])->toBe('es')
        ->and($tenant->settings['onboarding_profile_saved'])->toBeTrue();
});

test('saving procedures step persists selection and enforces plan max_procedures limit', function (): void {
    $this->seed(ProcedureSeeder::class);

    $plan = Plan::factory()->create(['slug' => 'starter', 'max_procedures' => 1]);
    $tenant = Tenant::factory()->create(['plan_id' => $plan->id]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);
    app(TenantContext::class)->set($tenant);

    // Exceeding plan allowance fails validation.
    $this->actingAs($owner)
        ->patch(route('onboarding.procedures.update'), [
            'procedures_enabled' => ['rhinoplasty', 'bbl'],
            'lead_capture_position' => 'end',
            'coordinator_emails' => ['desk@clinic.com'],
        ])
        ->assertSessionHasErrors('procedures_enabled');

    // Within allowance succeeds.
    $this->actingAs($owner)
        ->patch(route('onboarding.procedures.update'), [
            'procedures_enabled' => ['bbl'],
            'lead_capture_position' => 'beginning',
            'coordinator_emails' => ['desk@clinic.com'],
        ])
        ->assertRedirect();

    $tenant->refresh();

    expect($tenant->settings['procedures_enabled'])->toBe(['bbl'])
        ->and($tenant->settings['lead_capture_position'])->toBe('beginning')
        ->and($tenant->settings['coordinator_emails'])->toBe(['desk@clinic.com'])
        ->and($tenant->settings['onboarding_procedures_saved'])->toBeTrue()
        ->and($tenant->settings['clinic_configured'])->toBeTrue();
});

test('team invite step creates pre-verified user and enforces UserPolicy role restrictions', function (): void {
    Mail::fake();

    $tenant = Tenant::factory()->create();
    $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_ADMIN]);
    app(TenantContext::class)->set($tenant);

    // Admin cannot invite an Owner.
    $this->actingAs($admin)
        ->post(route('onboarding.team.store'), [
            'name' => 'Forbidden Owner',
            'email' => 'owner2@clinic.com',
            'role' => User::ROLE_OWNER,
        ])
        ->assertForbidden();

    // Admin can invite a Coordinator.
    $this->actingAs($admin)
        ->post(route('onboarding.team.store'), [
            'name' => 'Sofia Coordinator',
            'email' => 'sofia@clinic.com',
            'role' => User::ROLE_COORDINATOR,
        ])
        ->assertRedirect();

    $invited = User::where('email', 'sofia@clinic.com')->firstOrFail();

    expect($invited->tenant_id)->toBe($tenant->id)
        ->and($invited->role)->toBe(User::ROLE_COORDINATOR)
        ->and($invited->hasVerifiedEmail())->toBeTrue();

    Mail::assertSent(UserInviteMail::class);
});

test('completing onboarding marks wizard finished and clears auto-redirect', function (): void {
    $tenant = Tenant::factory()->withBaa()->create([
        'settings' => [
            'onboarding_required' => true,
            'onboarding_profile_saved' => true,
            'onboarding_procedures_saved' => true,
            'clinic_configured' => true,
        ],
    ]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);
    app(TenantContext::class)->set($tenant);

    $this->actingAs($owner)
        ->post(route('onboarding.complete'))
        ->assertRedirect(route('dashboard'));

    $tenant->refresh();

    expect($tenant->isOnboardingFinished())->toBeTrue()
        ->and($tenant->settings['onboarding_required'])->toBeFalse();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('onboarding', null));
});
