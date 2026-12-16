@extends('emails.layouts.luxury-dark')

@section('title', 'Executed HIPAA Business Associate Agreement')

@section('content')
    <h1>HIPAA Business Associate Agreement Executed</h1>
    <p>
        Your HIPAA Business Associate Agreement (BAA) between <strong>{{ $execution->legal_entity_name }}</strong>
        and <strong>{{ config('baa.business_associate.legal_name') }}</strong> has been executed and countersigned.
        Your clinic&rsquo;s patient intake portal is now unlocked.
    </p>

    <div class="card">
        <div class="metric-row">
            <span class="metric-label">Covered Entity</span>
            <span class="metric-value">{{ $execution->legal_entity_name }}</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">Authorized Signer</span>
            <span class="metric-value">{{ $execution->signer_name }} ({{ $execution->signer_title }})</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">BAA Version</span>
            <span class="metric-value">v{{ $execution->baa_version }}</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">Executed (UTC)</span>
            <span class="metric-value">{{ $execution->signed_at->utc()->format('Y-m-d H:i:s') }} UTC</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">Execution ID</span>
            <span class="metric-value" style="font-family: 'Courier New', monospace; font-size: 12px;">{{ $execution->id }}</span>
        </div>
        @if ($execution->document_sha256)
            <div class="metric-row">
                <span class="metric-label">PDF SHA-256</span>
                <span class="metric-value" style="font-family: 'Courier New', monospace; font-size: 11px;">{{ $execution->document_sha256 }}</span>
            </div>
        @endif
    </div>

    <p>
        A copy of your countersigned BAA is attached to this email and stored securely in your clinic workspace.
        You can download it at any time from Clinic Settings.
    </p>

    <div style="text-align: center;">
        <a href="{{ $settingsUrl }}" class="cta-btn">Open Clinic Settings →</a>
    </div>
@endsection

@section('footer-note')
    Sent by {{ config('baa.business_associate.legal_name') }} Compliance &bull; {{ config('baa.business_associate.compliance_email') }}
@endsection
