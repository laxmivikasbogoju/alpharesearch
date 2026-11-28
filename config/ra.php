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
        'audit_status', 'gstin',
        'social.x', 'social.linkedin', 'social.youtube', 'social.instagram',
    ],
];
