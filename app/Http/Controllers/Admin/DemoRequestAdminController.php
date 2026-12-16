<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicAccessRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DemoRequestAdminController extends Controller
{
    public function index(): Response
    {
        $requests = ClinicAccessRequest::query()
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'contacted' THEN 2 WHEN 'provisioned' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->get(['id', 'name', 'clinic_name', 'email', 'website_url', 'status', 'created_at'])
            ->map(fn (ClinicAccessRequest $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'clinic_name' => $item->clinic_name,
                'email' => $item->email,
                'website_url' => $item->website_url,
                'status' => $item->status,
                'created_at' => $item->created_at?->toDateString(),
            ]);

        return Inertia::render('admin/demo-requests/index', [
            'requests' => $requests,
        ]);
    }

    public function updateStatus(Request $request, ClinicAccessRequest $clinicAccessRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                ClinicAccessRequest::STATUS_PENDING,
                ClinicAccessRequest::STATUS_CONTACTED,
                ClinicAccessRequest::STATUS_PROVISIONED,
                ClinicAccessRequest::STATUS_DISMISSED,
            ])],
        ]);

        $clinicAccessRequest->update([
            'status' => $validated['status'],
        ]);

        return back()->with('flash.success', 'Demo request status updated.');
    }
}
