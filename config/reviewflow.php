<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Experience Topics by Business Category
    |--------------------------------------------------------------------------
    |
    | Neutral, genuine experience areas customers can select when sharing
    | feedback. Businesses can override these via business_settings.preferences.
    |
    */
    'default_topics' => [
        'Restaurant / Cafe' => [
            'Food quality',
            'Taste',
            'Staff service',
            'Cleanliness',
            'Ambience',
            'Value for money',
        ],
        'Retail / Shop' => [
            'Product quality',
            'Product variety',
            'Staff assistance',
            'Shopping experience',
            'Store cleanliness',
            'Value for money',
        ],
        'Hotel / Hospitality' => [
            'Room cleanliness',
            'Staff hospitality',
            'Check-in experience',
            'Comfort',
            'Location',
            'Overall experience',
        ],
        'Automobile / Service Center' => [
            'Service quality',
            'Staff behavior',
            'Repair experience',
            'Communication',
            'Delivery time',
            'Overall experience',
        ],
        'Healthcare / Clinic' => [
            'Doctor & care quality',
            'Staff friendliness',
            'Wait time',
            'Cleanliness & hygiene',
            'Clear communication',
            'Overall experience',
        ],
        'Professional Services' => [
            'Service quality',
            'Expertise & advice',
            'Communication',
            'Timeliness',
            'Value for money',
            'Overall experience',
        ],
        'Manufacturing' => [
            'Product quality',
            'Order handling',
            'Packaging',
            'Delivery',
            'Communication',
            'Overall business experience',
        ],
        'Education' => [
            'Teaching quality',
            'Staff support',
            'Learning environment',
            'Course materials',
            'Communication',
            'Overall experience',
        ],
        'Beauty / Salon' => [
            'Service quality',
            'Stylist / staff care',
            'Cleanliness & hygiene',
            'Ambience',
            'Value for money',
            'Overall experience',
        ],
    ],

    'fallback_topics' => [
        'Quality of service',
        'Staff friendliness',
        'Communication',
        'Cleanliness & presentation',
        'Value for money',
        'Overall experience',
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Review Assistant Configuration
    |--------------------------------------------------------------------------
    */
    'ai' => [
        'driver' => env('REVIEWFLOW_AI_DRIVER', 'fallback'),
        'timeout' => (int) env('REVIEWFLOW_AI_TIMEOUT', 12),
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],
    ],

    'languages' => [
        'en' => 'English',
        'hi' => 'Hindi',
        'mr' => 'Marathi',
    ],

    'tones' => [
        'natural' => 'Natural',
        'friendly' => 'Friendly',
        'professional' => 'Professional',
        'simple' => 'Simple',
    ],

    'allow_public_registration' => (bool) env('REVIEWFLOW_ALLOW_PUBLIC_REGISTRATION', true),

    'super_admin_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('REVIEWFLOW_SUPER_ADMIN_EMAILS', ''))
    ))),

    'android' => [
        'package_id' => env('ANDROID_TWA_PACKAGE_ID', 'com.gsmdigitalsolutions.ai'),
        'apk_filename' => env('ANDROID_APK_FILENAME', 'gsm-digital-solutions-ai.apk'),
        'apk_version' => env('ANDROID_APK_VERSION'),
        'apk_release_date' => env('ANDROID_APK_RELEASE_DATE'),
        'sha256_fingerprints' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ANDROID_TWA_SHA256_FINGERPRINTS', ''))
        ))),
    ],
];

