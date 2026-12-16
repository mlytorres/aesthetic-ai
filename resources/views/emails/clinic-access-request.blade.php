@extends('emails.layouts.luxury-dark')

@section('title', 'New Demo Request — ' . $accessRequest->clinic_name)

@section('content')
    <h1>New Clinic Demo Request</h1>
    <p>
        A prospective clinic submitted the <strong>Request a Demo</strong> form on the homepage.
    </p>

    <div class="card">
        <div class="metric-row">
            <span class="metric-label">Clinic Name</span>
            <span class="metric-value">{{ $accessRequest->clinic_name }}</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">Contact Name</span>
            <span class="metric-value">{{ $accessRequest->name }}</span>
        </div>
        <div class="metric-row">
            <span class="metric-label">Work Email</span>
            <span class="metric-value">{{ $accessRequest->email }}</span>
        </div>
        @if ($accessRequest->website_url)
            <div class="metric-row">
                <span class="metric-label">Website</span>
                <span class="metric-value">{{ $accessRequest->website_url }}</span>
            </div>
        @endif
        <div class="metric-row">
            <span class="metric-label">Submitted</span>
            <span class="metric-value">{{ $accessRequest->created_at?->utc()->format('Y-m-d H:i:s') }} UTC</span>
        </div>
    </div>

    <div style="text-align: center;">
        <a href="{{ $adminUrl }}" class="cta-btn">Review in Demo Requests →</a>
    </div>
@endsection

@section('footer-note')
    Internal SymetriHealth Platform Notification
@endsection
