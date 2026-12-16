<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ClinicAccessRequestReceivedMail;
use App\Models\ClinicAccessRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ClinicAccessRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
        ]);

        $accessRequest = ClinicAccessRequest::create($validated);

        Log::info('Clinic Platform Access Request Received', [
            'request_id' => $accessRequest->id,
            'clinic' => $accessRequest->clinic_name,
        ]);

        $superAdminEmails = User::whereNull('tenant_id')
            ->pluck('email')
            ->all();

        $notifyEmail = config('app.demo_notify_email');
        if (is_string($notifyEmail) && $notifyEmail !== '') {
            $superAdminEmails[] = $notifyEmail;
        }

        $recipients = collect($superAdminEmails)
            ->filter(fn (mixed $email): bool => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(fn (string $email): string => strtolower($email))
            ->values();

        foreach ($recipients as $recipient) {
            Mail::to($recipient)->queue(new ClinicAccessRequestReceivedMail($accessRequest));
        }

        return back()->with('success', 'Your request has been securely submitted! Our team will review your clinic and reach out shortly.');
    }
}
