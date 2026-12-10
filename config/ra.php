<?php

/*
|--------------------------------------------------------------------------
| Research Analyst identity & compliance configuration
|--------------------------------------------------------------------------
|
| Values come from .env. Any key listed in `editable` can be overridden at
| runtime by an admin from the Settings screen (stored in the `settings`
| table). Read values through the `ra_setting()` helper, never config()
| directly in views, so admin overrides are respected.
|
| NOTE: The defaults below are DEMO PLACEHOLDERS. Replace every value before
| going live (see COMPLIANCE_TODO.md).
|
*/

return [

    'name' => env('RA_NAME', 'Demo Research Analyst'),
    /** Title shown before the RA's name in CMS documents ([[name]]); empty for none. */
    'name_prefix' => env('RA_NAME_PREFIX', 'Mr.'),
    'brand' => env('RA_BRAND', 'AlphaResearch'),
    'sebi_reg_no' => env('RA_SEBI_REG_NO', 'INH000000000'),
    'bse_enlistment_no' => env('RA_BSE_ENLISTMENT_NO', '0000'),
    'reg_validity' => env('RA_REG_VALIDITY', '01 Jan 2026 – Perpetual'),
    'type' => env('RA_TYPE', 'Individual'),
    'office_address' => env('RA_OFFICE_ADDRESS', '123 Demo Street, Mumbai, Maharashtra 400001'),
    'email' => env('RA_EMAIL', 'research@example.com'),
    'phone' => env('RA_PHONE', '+91 00000 00000'),
    'whatsapp' => env('RA_WHATSAPP', '910000000000'),
    'telegram_url' => env('RA_TELEGRAM_URL', ''),

    'compliance_officer' => [
        'name' => env('RA_COMPLIANCE_OFFICER_NAME', 'Demo Compliance Officer'),
        'email' => env('RA_COMPLIANCE_OFFICER_EMAIL', 'compliance@example.com'),
        'phone' => env('RA_COMPLIANCE_OFFICER_PHONE', '+91 00000 00000'),
    ],

    'grievance_officer' => [
        'name' => env('RA_GRIEVANCE_OFFICER_NAME', 'Demo Grievance Officer'),
        'email' => env('RA_GRIEVANCE_EMAIL', 'grievance@example.com'),
    ],

    'cefcom_info_url' => env('RA_CEFCOM_INFO_URL', 'https://www.bseindia.com/'),

    // Grievance timelines (days) shown on the Compliance & Grievance desk.
    'grievance' => [
        'acknowledge_within_days' => (int) env('RA_GRIEVANCE_ACK_DAYS', 7),
        'resolve_within_days' => (int) env('RA_GRIEVANCE_RESOLVE_DAYS', 21),
    ],

    // Free-text shown in the "Annual compliance audit" block (admin-editable).
    'audit_status' => env('RA_AUDIT_STATUS', 'Annual compliance audit for FY 2025-26: to be updated.'),

    // "About the Analyst" section.
    'analyst' => [
        'qualifications' => env('RA_ANALYST_QUALIFICATIONS') ?: 'B.Tech (Information Technology) · CMT Level I (CMT Association) · NISM Series XV – Research Analyst',
        'experience' => env('RA_ANALYST_EXPERIENCE') ?: '6+ years in financial markets',
        'bio' => env('RA_ANALYST_BIO') ?: 'Mr. Banavatu Sai Dinesh holds a Bachelor of Technology in Information Technology, has successfully passed Level I of the Chartered Market Technician (CMT) Program conducted by the CMT Association, has cleared NISM Series XV – Research Analyst, and has over six years of experience in financial markets.',
        'photo_url' => env('RA_ANALYST_PHOTO_URL', ''), // blank = placeholder illustration
        'nism_certificate_url' => env('RA_NISM_CERTIFICATE_URL', ''), // footer "NISM Certificate" link; blank = not shown
    ],

    // Public complaints disclosure: first month shown (YYYY-MM). Months from here to last
    // month with no published figures are shown as zero.
    'complaints_disclosure_start' => env('RA_COMPLAINTS_DISCLOSURE_START', '2026-10'),

    /*
    | Regulator / public grievance resources. VERIFY these against sebi.gov.in
    | before go-live (listed in COMPLIANCE_TODO.md).
    */
    'regulator' => [
        'sebi_address' => 'Securities and Exchange Board of India, SEBI Bhavan, Plot No. C4-A, "G" Block, Bandra-Kurla Complex, Bandra (East), Mumbai 400051, Maharashtra',
        'sebi_toll_free' => ['1800 266 7575', '1800 22 7575'],
        'sebi_tel' => ['+91-22-26449000', '+91-22-40459000'],
        'sebi_fax' => '+91-22-26449019-22 / 40459019-22',
        'sebi_email' => 'sebi@sebi.gov.in',
        // SEBI local/regional office shown in the footer.
        'sebi_local_office' => [
            'address' => 'NBCC Complex, Office Tower-1, 8th Floor, Plate B, East Kidwai Nagar, New Delhi – 110023',
            'tel' => '+91-011-69012998',
            'email' => 'sebinro@sebi.gov.in',
        ],
        'scores_url' => 'https://scores.sebi.gov.in',
        'smart_odr_url' => 'https://smartodr.in',
        'sebi_investor_url' => 'https://investor.sebi.gov.in',
        'sebi_url' => 'https://www.sebi.gov.in',
        'cybercrime_url' => 'https://cybercrime.gov.in',
        'cybercrime_helpline' => '1930',
        'fno_study_line' => '9 out of 10 individual traders in the equity Futures & Options segment incurred net losses (SEBI study, FY2022–FY2024).',
    ],

    // KYC via KRA. "manual" = admin checks the KRA portal and marks status; "api" = future CVL/NDML/CAMS integration.
    'kra' => [
        'driver' => env('KRA_DRIVER', 'manual'),
        // SEBI requires KYC of fee-paying clients: by default a client can pay only after KRA status is Verified.
        'require_verified_before_payment' => (bool) env('KRA_REQUIRED_BEFORE_PAYMENT', true),
    ],

    // Mobile OTP verification during onboarding: "disabled" (no OTP) or "log" (writes the OTP to the log, for testing).
    // Add an SMS gateway by implementing App\Services\Otp\OtpSender and registering it in AppServiceProvider.
    'mobile_otp' => [
        'driver' => env('MOBILE_OTP_DRIVER', 'disabled'),
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    // Fee collection gateway (see App\Services\Payments\PaymentGateway). Only "cefcom_manual" exists today.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'cefcom_manual'),

    // Client login lockout: N failed attempts per email+IP within the window → locked for the window.
    'security' => [
        // Signed-in clients and admins are logged out after this many idle minutes.
        'idle_timeout_minutes' => (int) env('IDLE_TIMEOUT_MINUTES', 30),
        // Redirect http:// to https:// and generate https URLs (on by default in production).
        'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV') === 'production'),
        // Content-Security-Policy and related headers.
        'csp' => (bool) env('CSP_ENABLED', true),
        'hsts_max_age' => (int) env('HSTS_MAX_AGE', 31536000),
    ],

    'login_lockout' => [
        'max_attempts' => 5,
        'decay_minutes' => 15,
    ],

    // Extra line in the mandatory disclosure footer printed under every recommendation (admin-editable).
    'recommendation_disclosure_note' => env('RA_RECOMMENDATION_DISCLOSURE_NOTE') ?: 'The Research Analyst and its associates have no financial interest, and do not hold 1% or more, in the subject company, and have received no compensation from it, unless stated in the call above.',

    // Staff inbox for new leads, payment submissions and complaints.
    'notify_email' => env('ADMIN_NOTIFY_EMAIL', env('RA_EMAIL', 'research@example.com')),

    // Non-obvious Filament admin panel path, e.g. "ra-console".
    'admin_path' => trim(env('ADMIN_PATH', 'ra-console'), '/'),

    // Invoice numbering prefix, e.g. AR/2026-27/000123
    'invoice_prefix' => env('RA_INVOICE_PREFIX', 'AR'),

    // GSTIN printed on invoices (blank = not registered under GST).
    'gstin' => env('RA_GSTIN', ''),

    // Bump when the disclaimer-gate text materially changes to force re-acknowledgement.
    'disclaimer_version' => env('RA_DISCLAIMER_VERSION', '2026-11'),

    // Social links shown in the footer (blank = hidden).
    'social' => [
        'x' => env('RA_SOCIAL_X', ''),
        'linkedin' => env('RA_SOCIAL_LINKEDIN', ''),
        'youtube' => env('RA_SOCIAL_YOUTUBE', ''),
        'instagram' => env('RA_SOCIAL_INSTAGRAM', ''),
    ],

    // First admin account created by `php artisan db:seed` (change the password after first login).
    'seed_admin' => [
        'name' => env('ADMIN_NAME', 'RA Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Seed demo clients / recommendations / payments. Forced off when APP_ENV=production.
    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', true),

    // App version shown in the footer.
    'version' => env('APP_VERSION', '1.0.0'),

    /*
    | Keys (dot-notation, relative to this file) an admin may override from
    | the Settings screen. Anything not listed here is .env-only.
    */
    'editable' => [
        'name', 'brand', 'sebi_reg_no', 'bse_enlistment_no', 'reg_validity', 'type',
        'office_address', 'email', 'phone', 'whatsapp', 'telegram_url',
        'compliance_officer.name', 'compliance_officer.email', 'compliance_officer.phone',
        'grievance_officer.name', 'grievance_officer.email',
        'cefcom_info_url', 'grievance.acknowledge_within_days', 'grievance.resolve_within_days',
        'audit_status', 'gstin', 'recommendation_disclosure_note',
        'analyst.qualifications', 'analyst.experience', 'analyst.bio', 'analyst.photo_url',
        'social.x', 'social.linkedin', 'social.youtube', 'social.instagram',
    ],
];
