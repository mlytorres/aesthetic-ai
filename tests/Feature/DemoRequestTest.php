<?php

declare(strict_types=1);

use App\Mail\ClinicAccessRequestReceivedMail;
use App\Models\ClinicAccessRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('submitting demo request stores record and queues notification emails to super-admins and notify email', function (): void {
    Mail::fake();
    config(['app.demo_notify_email' => 'sales@symetrihealth.com']);

    $superAdmin = User::factory()->create([
        'tenant_id' => null,
        'email' => 'founder@symetrihealth.com',
    ]);

    $this->post(route('access-requests.store'), [
        'name' => 'Dr. Marcus Vance',
        'clinic_name' => 'Beverly Hills Aesthetics',
        'email' => 'marcus@bh-aesthetics.com',
        'website_url' => 'https://bh-aesthetics.com',
    ])->assertRedirect();

    $requestRecord = ClinicAccessRequest::where('email', 'marcus@bh-aesthetics.com')->first();

    expect($requestRecord)->not->toBeNull()
        ->and($requestRecord->clinic_name)->toBe('Beverly Hills Aesthetics')
        ->and($requestRecord->status)->toBe(ClinicAccessRequest::STATUS_PENDING);

    Mail::assertQueued(ClinicAccessRequestReceivedMail::class, function (ClinicAccessRequestReceivedMail $mail) use ($superAdmin): bool {
        return $mail->hasTo($superAdmin->email);
    });

    Mail::assertQueued(ClinicAccessRequestReceivedMail::class, function (ClinicAccessRequestReceivedMail $mail): bool {
        return $mail->hasTo('sales@symetrihealth.com');
    });
});

test('super admin can view demo requests inbox and update status while tenant user is forbidden', function (): void {
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    $tenant = Tenant::factory()->create();
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);

    $demoRequest = ClinicAccessRequest::create([
        'name' => 'Dr. Alice Chen',
        'clinic_name' => 'Pacific Plastic Surgery',
        'email' => 'alice@pacificps.com',
        'website_url' => null,
        'status' => ClinicAccessRequest::STATUS_PENDING,
    ]);

    $this->actingAs($owner)
        ->get(route('admin.demo-requests.index'))
        ->assertForbidden();

    $this->actingAs($owner)
        ->patch(route('admin.demo-requests.status.update', $demoRequest), [
            'status' => ClinicAccessRequest::STATUS_CONTACTED,
        ])
        ->assertForbidden();

    $this->actingAs($superAdmin)
        ->get(route('admin.demo-requests.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/demo-requests/index')
            ->has('requests', 1)
            ->where('requests.0.clinic_name', 'Pacific Plastic Surgery'));

    $this->actingAs($superAdmin)
        ->patch(route('admin.demo-requests.status.update', $demoRequest), [
            'status' => ClinicAccessRequest::STATUS_CONTACTED,
        ])
        ->assertRedirect();

    expect($demoRequest->fresh()->status)->toBe(ClinicAccessRequest::STATUS_CONTACTED);
});

test('creating a tenant with demo_request_id marks the demo request provisioned', function (): void {
    Mail::fake();

    $superAdmin = User::factory()->create(['tenant_id' => null]);
    $plan = Plan::factory()->create(['slug' => 'growth']);

    $demoRequest = ClinicAccessRequest::create([
        'name' => 'Dr. Sofia Perez',
        'clinic_name' => 'Coral Gables Aesthetics',
        'email' => 'sofia@coralgables.com',
        'website_url' => 'https://coralgables.com',
        'status' => ClinicAccessRequest::STATUS_CONTACTED,
    ]);

    $this->actingAs($superAdmin)
        ->post(route('admin.tenants.store'), [
            'name' => 'Coral Gables Aesthetics',
            'slug' => 'coral-gables-aesthetics',
            'plan_id' => $plan->id,
            'owner_name' => 'Dr. Sofia Perez',
            'owner_email' => 'sofia@coralgables.com',
            'procedures' => ['rhinoplasty'],
            'demo_request_id' => $demoRequest->id,
        ])
        ->assertRedirect();

    expect(Tenant::where('slug', 'coral-gables-aesthetics')->exists())->toBeTrue()
        ->and($demoRequest->fresh()->status)->toBe(ClinicAccessRequest::STATUS_PROVISIONED);
});

test('register page receives exact apex appDomain from app config', function (): void {
    config(['app.url' => 'https://aesthetic-ai.test']);

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/register')
            ->where('appDomain', 'aesthetic-ai.test'));
});
