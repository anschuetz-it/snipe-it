<?php

return [
    'profiles_path' => env(
        'LDAP_SYNC_PROFILES_PATH',
        '/var/lib/snipeit/config/ldap-sync-profiles.json',
    ),

    'maximum_file_size' => (int) env(
        'LDAP_SYNC_PROFILES_MAX_BYTES',
        1048576,
    ),

    'schedule' => [
        'enabled' => env(
            'LDAP_SYNC_SCHEDULE_ENABLED',
            false,
        ),

        'minute' => max(
            0,
            min(
                59,
                (int) env(
                    'LDAP_SYNC_SCHEDULE_MINUTE',
                    0,
                ),
            ),
        ),

        'start' => env(
            'LDAP_SYNC_SCHEDULE_START',
            '05:00',
        ),

        'end' => env(
            'LDAP_SYNC_SCHEDULE_END',
            '18:59',
        ),

        'timezone' => env(
            'LDAP_SYNC_SCHEDULE_TIMEZONE',
            env('APP_TIMEZONE', 'UTC'),
        ),

        'overlap_minutes' => max(
            1,
            (int) env(
                'LDAP_SYNC_OVERLAP_MINUTES',
                180,
            ),
        ),

        'log_path' => env(
            'LDAP_SYNC_LOG_PATH',
            storage_path('logs/ldap-sync.log'),
        ),
    ],
];
