<?php

return [
    'name' => [
        'en' => 'Alqasr Almalaky Calendar',
        'ar' => 'تقويم القصر الملكي',
    ],

    'firebase' => [
        'api_key' => env('FIREBASE_API_KEY'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'database_id' => env('FIREBASE_DATABASE_ID', '(default)'),
        // Seconds before an HTTP call to Firebase is considered failed (offline)
        'connect_timeout' => 3,
        'timeout' => 8,
    ],

    'sync_interval' => (int) env('ALQASR_SYNC_INTERVAL', 30),

    'username_domain' => env('ALQASR_USERNAME_DOMAIN', 'alqasr-almalaky.app'),

    'auto_bind_first_device' => filter_var(env('ALQASR_AUTO_BIND_FIRST_DEVICE', true), FILTER_VALIDATE_BOOL),

    'currency' => [
        'symbol' => env('ALQASR_CURRENCY_SYMBOL', '₪'),
        'code' => env('ALQASR_CURRENCY_CODE', 'ILS'),
    ],

    'locales' => ['ar', 'en'],

    // A reservation starting before this time is a morning reservation (own colour and filter).
    'morning_before' => env('ALQASR_MORNING_BEFORE', '14:00'),

    // Defaults for the venue details. Admins change them in Settings (synced to every phone).
    'venue' => [
        'location' => env('ALQASR_VENUE_LOCATION', 'خانيونس - جنوب أبراج طيبة'),
        'phone' => env('ALQASR_VENUE_PHONE', '0592475403'),
        // The venue's own DJ, used for every reservation unless "External DJ" is chosen.
        'dj_name' => env('ALQASR_VENUE_DJ_NAME', 'أحمد النجار'),
        'dj_phone' => env('ALQASR_VENUE_DJ_PHONE', '+972592758021'),
        // How often (minutes) phones re-read the venue details from Firebase.
        'refresh_minutes' => 10,
    ],

    // Reminder notifications before a reservation (to the person who added it + all admins)
    'reminders' => [
        'days_before' => (int) env('ALQASR_REMINDER_DAYS', 3),
        'hour' => (int) env('ALQASR_REMINDER_HOUR', 10),   // local time of day the reminder appears
        'horizon_days' => 120,                              // only schedule reservations this far ahead
    ],

    // In-app updates from GitHub Releases (public repo). The release workflow fills the repo in.
    'updates' => [
        'repo' => env('ALQASR_UPDATE_REPO'),          // e.g. "ahmedsalheia/alqasr-calendar"
        'check_hours' => (int) env('ALQASR_UPDATE_CHECK_HOURS', 6),
        // Automatic checks only in release builds (local/debug builds would always look outdated).
        'auto_check' => filter_var(env('ALQASR_UPDATE_AUTO_CHECK', env('APP_ENV') === 'production'), FILTER_VALIDATE_BOOL),
    ],

    // First day of the week in the month grid: 0 = Sunday ... 6 = Saturday
    'week_starts_on' => (int) env('ALQASR_WEEK_STARTS_ON', 5),   // 5 = Friday (weeks run Friday → Thursday)
];
