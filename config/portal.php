<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal Identity & Release Metadata
    |--------------------------------------------------------------------------
    */

    'name' => 'Project Financial Management System',
    'short_name' => 'PFMS',
    'version' => '1.1.0',
    'phase' => 'Phase 5 — Enterprise Complete (V1.1)',
    'release_date' => '2026-12-23',

    /*
    |--------------------------------------------------------------------------
    | Financial & Attachment Defaults
    |--------------------------------------------------------------------------
    */

    'currency_default' => env('PORTAL_CURRENCY_DEFAULT', 'BDT'),
    'mail_notifications' => (bool) env('PORTAL_MAIL_NOTIFICATIONS', false),
    'attachment_max_kb' => 10240,
    'attachment_allowed_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],

];
