<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Active BAA Template Version
    |--------------------------------------------------------------------------
    |
    | Version string recorded on every digital BaaExecution record and rendered
    | on countersigned PDFs.
    |
    */
    'current_version' => env('BAA_CURRENT_VERSION', '1.0'),

    /*
    |--------------------------------------------------------------------------
    | Template Effective Date
    |--------------------------------------------------------------------------
    */
    'effective_date' => env('BAA_TEMPLATE_EFFECTIVE_DATE', '2026-01-01'),

    /*
    |--------------------------------------------------------------------------
    | Private Storage Disk for Executed BAA PDFs
    |--------------------------------------------------------------------------
    |
    | Defaults to the private 'local' disk for local dev and tests. Set to
    | 's3' in production so executed agreements are stored with SSE-KMS.
    |
    */
    'storage_disk' => env('BAA_STORAGE_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Business Associate Legal & Countersignature Details
    |--------------------------------------------------------------------------
    |
    | Used both inside the in-app agreement viewer and as the automated
    | Business Associate countersignature on self-serve digital BAAs.
    |
    */
    'business_associate' => [
        'legal_name' => env('BAA_ENTITY_NAME', 'SymetriHealth, Inc.'),
        'address' => env('BAA_ENTITY_ADDRESS', '1200 Brickell Ave, Suite 1950, Miami, FL 33131'),
        'officer_name' => env('BAA_OFFICER_NAME', 'SymetriHealth Privacy & Security Officer'),
        'officer_title' => env('BAA_OFFICER_TITLE', 'Chief Privacy & Security Officer'),
        'compliance_email' => env('BAA_COMPLIANCE_EMAIL', 'compliance@symetrihealth.com'),
    ],
];
