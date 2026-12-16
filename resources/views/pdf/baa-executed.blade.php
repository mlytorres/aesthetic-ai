<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Executed HIPAA Business Associate Agreement — {{ $execution->legal_entity_name }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        @page {
            size: letter;
            margin: 16mm 18mm;
        }

        body {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 10.5pt;
            color: #111827;
            background: #ffffff;
            line-height: 1.5;
        }

        .doc-header {
            border-bottom: 2px solid #0E9E8E;
            padding-bottom: 12px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .brand {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #0E9E8E;
        }

        .doc-subtitle {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            color: #4B5563;
            margin-top: 2px;
        }

        .doc-meta {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            text-align: right;
            font-size: 8.5pt;
            color: #4B5563;
        }

        .parties-grid {
            display: flex;
            gap: 16px;
            margin-bottom: 18px;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        .party-box {
            flex: 1;
            border: 1px solid #D1D5DB;
            border-radius: 6px;
            padding: 10px 12px;
            background: #F9FAFB;
        }

        .party-label {
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6B7280;
            margin-bottom: 4px;
        }

        .party-name {
            font-size: 10pt;
            font-weight: 700;
            color: #111827;
        }

        .party-detail {
            font-size: 8.5pt;
            color: #374151;
            margin-top: 2px;
        }

        .baa-agreement h2 {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 13pt;
            font-weight: 700;
            color: #111827;
            margin-bottom: 10px;
            text-align: center;
        }

        .baa-agreement h3 {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            font-weight: 700;
            color: #111827;
            margin-top: 12px;
            margin-bottom: 4px;
        }

        .baa-agreement p {
            margin-bottom: 8px;
            text-align: justify;
        }

        .baa-agreement ul {
            margin: 4px 0 8px 18px;
        }

        .baa-agreement li {
            margin-bottom: 4px;
        }

        .signatures-section {
            margin-top: 24px;
            page-break-inside: avoid;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        .signatures-title {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #111827;
            border-bottom: 1px solid #D1D5DB;
            padding-bottom: 4px;
            margin-bottom: 12px;
        }

        .signatures-grid {
            display: flex;
            gap: 18px;
        }

        .sig-card {
            flex: 1;
            border: 1px solid #D1D5DB;
            border-radius: 6px;
            padding: 12px;
        }

        .sig-role {
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #0E9E8E;
            margin-bottom: 8px;
        }

        .sig-script {
            font-family: Georgia, 'Times New Roman', serif;
            font-style: italic;
            font-size: 15pt;
            color: #111827;
            border-bottom: 1px solid #9CA3AF;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }

        .sig-line {
            font-size: 8.5pt;
            color: #374151;
            margin-bottom: 2px;
        }

        .audit-box {
            margin-top: 16px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            background: #F8FAFC;
            padding: 10px 12px;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 8pt;
            color: #334155;
            page-break-inside: avoid;
        }

        .audit-box h4 {
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #0F172A;
            margin-bottom: 6px;
        }

        .audit-row {
            margin-bottom: 2px;
            word-break: break-all;
        }

        .mono {
            font-family: 'Courier New', monospace;
            font-size: 7.5pt;
        }
    </style>
</head>
<body>
    <div class="doc-header">
        <div>
            <div class="brand">SymetriHealth</div>
            <div class="doc-subtitle">Executed HIPAA Business Associate Agreement</div>
        </div>
        <div class="doc-meta">
            <div><strong>Version:</strong> {{ $execution->baa_version }}</div>
            <div><strong>Execution ID:</strong> <span class="mono">{{ $execution->id }}</span></div>
            <div><strong>Executed (UTC):</strong> {{ $execution->signed_at->utc()->format('Y-m-d H:i:s') }} UTC</div>
        </div>
    </div>

    <div class="parties-grid">
        <div class="party-box">
            <div class="party-label">Covered Entity (Clinic)</div>
            <div class="party-name">{{ $execution->legal_entity_name }}</div>
            <div class="party-detail">{{ $execution->business_address }}</div>
            <div class="party-detail">Workspace Slug: <span class="mono">{{ $tenant->slug }}</span></div>
        </div>
        <div class="party-box">
            <div class="party-label">Business Associate</div>
            <div class="party-name">{{ $businessAssociate['legal_name'] }}</div>
            <div class="party-detail">{{ $businessAssociate['address'] }}</div>
            <div class="party-detail">Compliance: {{ $businessAssociate['compliance_email'] }}</div>
        </div>
    </div>

    @include('legal.baa.v1', [
        'version' => $execution->baa_version,
        'coveredEntityName' => $execution->legal_entity_name,
        'coveredEntityAddress' => $execution->business_address,
        'businessAssociateName' => $businessAssociate['legal_name'],
        'businessAssociateAddress' => $businessAssociate['address'],
        'effectiveDate' => $execution->signed_at->utc()->toDateString(),
    ])

    <div class="signatures-section">
        <div class="signatures-title">Execution &amp; Countersignature</div>

        <div class="signatures-grid">
            <div class="sig-card">
                <div class="sig-role">Covered Entity — Authorized Signer</div>
                <div class="sig-script">{{ $execution->typed_signature ?: $execution->signer_name }}</div>
                <div class="sig-line"><strong>Name:</strong> {{ $execution->signer_name }}</div>
                <div class="sig-line"><strong>Title:</strong> {{ $execution->signer_title }}</div>
                <div class="sig-line"><strong>Email:</strong> {{ $execution->signer_email }}</div>
                <div class="sig-line"><strong>Entity:</strong> {{ $execution->legal_entity_name }}</div>
                <div class="sig-line"><strong>Signed At:</strong> {{ $execution->signed_at->utc()->toIso8601String() }}</div>
            </div>

            <div class="sig-card">
                <div class="sig-role">Business Associate — Countersignature</div>
                <div class="sig-script">{{ $businessAssociate['officer_name'] }}</div>
                <div class="sig-line"><strong>Officer:</strong> {{ $businessAssociate['officer_name'] }}</div>
                <div class="sig-line"><strong>Title:</strong> {{ $businessAssociate['officer_title'] }}</div>
                <div class="sig-line"><strong>Entity:</strong> {{ $businessAssociate['legal_name'] }}</div>
                <div class="sig-line"><strong>Countersigned:</strong> {{ $execution->signed_at->utc()->toIso8601String() }}</div>
            </div>
        </div>

        <div class="audit-box">
            <h4>Electronic Signature Audit Certificate (ESIGN / UETA)</h4>
            <div class="audit-row"><strong>Execution Method:</strong> {{ $execution->execution_method }}</div>
            <div class="audit-row"><strong>ESIGN / Electronic Record Consent:</strong> {{ $execution->esign_consent_accepted ? 'Accepted' : 'Not recorded' }}</div>
            <div class="audit-row"><strong>Authorized Representative Attestation:</strong> {{ $execution->authority_attested ? 'Confirmed' : 'Not recorded' }}</div>
            <div class="audit-row"><strong>Signer IP Address:</strong> <span class="mono">{{ $execution->ip_address ?? 'unavailable' }}</span></div>
            <div class="audit-row"><strong>User-Agent:</strong> <span class="mono">{{ $execution->user_agent ?? 'unavailable' }}</span></div>
            <div class="audit-row"><strong>Agreement Text SHA-256:</strong> <span class="mono">{{ $execution->baa_content_sha256 ?? 'n/a' }}</span></div>
        </div>
    </div>
</body>
</html>
