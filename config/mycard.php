<?php

return [
    'base_url' => env('MYCARD_BASE_URL', env('APP_URL', 'http://localhost')),
    'admin_email' => env('MYCARD_ADMIN_EMAIL', 'admin@example.com'),
    'admin_password' => env('MYCARD_ADMIN_PASSWORD', 'change-me'),
    'owner' => [
        'name' => env('MYCARD_OWNER_NAME', 'Alex Example'),
        'role' => env('MYCARD_OWNER_ROLE', 'Independent consultant'),
        'tagline' => env('MYCARD_OWNER_TAGLINE', 'Practical systems, software, and AI.'),
        'email' => env('MYCARD_OWNER_EMAIL', 'owner@example.com'),
        'phone' => env('MYCARD_OWNER_PHONE', ''),
        'website' => env('MYCARD_OWNER_WEBSITE', 'https://example.com'),
        'linkedin' => env('MYCARD_OWNER_LINKEDIN', 'https://www.linkedin.com'),
        'booking' => env('MYCARD_OWNER_BOOKING', 'https://example.com/book'),
        'location' => env('MYCARD_OWNER_LOCATION', 'Example City, ST'),
    ],
];
