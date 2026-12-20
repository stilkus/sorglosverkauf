<?php
/**
 * Hostinger production configuration.
 *
 * Set smtp.pass directly on Hostinger. Never commit the password to Git.
 * This file is protected by .htaccess and excluded from Git.
 */
declare(strict_types=1);

return [
    'base_url' => 'https://sorglosverkauf.de',
    'business_name' => 'Sorglosverkauf',
    'notify_email' => 'sorglosverkauf@gmail.com',
    'mail_from' => 'info@sorglosverkauf.de',
    'mail_from_name' => 'Sorglosverkauf',

    'smtp' => [
        'enabled' => true,
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'secure' => 'ssl',
        'auth' => true,
        'user' => 'info@sorglosverkauf.de',
        'pass' => '1234567890Aa@',
    ],

    // Google Analytics remains inactive until a real G-... ID is configured.
    'analytics_id' => '',
    'phone_display' => '+49 177 4332416',
    'whatsapp' => 'https://wa.me/491774332416',
    'offer_time' => 'innerhalb eines Werktags',

    // Only add Hostinger proxy CIDRs when the exact proxy setup is known.
    'trusted_proxies' => [],
    'ip_salt' => '39ffa7f0c965819a44ed9d5a95beca0cebff672c3f15dccc31c4924ec238f550',

    'rate_send_per_hour' => 5,
    'rate_send_per_10min' => 3,
    'rate_send_min_interval' => 60,
    'rate_token_per_10min' => 60,
    'rate_api_per_10min' => 300,
    'bot_min_token_age' => 2,
    'pow_difficulty' => 16,

    'lead_retention_days' => 180,
    'max_photos' => 5,
    'max_photo_bytes' => 5000000,
];
