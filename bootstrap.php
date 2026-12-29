<?php

// PHPUnit applies its XML environment before loading this file. Keep Laravel's
// server-variable adapter consistent with those values, even when the terminal
// already exports database settings for the real cafe application.
require dirname(__DIR__).'/vendor/autoload.php';

foreach (['APP_ENV', 'APP_KEY', 'APP_MAINTENANCE_DRIVER', 'BCRYPT_ROUNDS',
    'BROADCAST_CONNECTION', 'CACHE_STORE', 'DB_CONNECTION', 'DB_DATABASE',
    'DB_URL', 'DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD', 'MAIL_MAILER',
    'QUEUE_CONNECTION', 'SESSION_DRIVER', 'PULSE_ENABLED', 'TELESCOPE_ENABLED',
    'NIGHTWATCH_ENABLED'] as $name) {
    if (array_key_exists($name, $_ENV)) {
        $_SERVER[$name] = $_ENV[$name];
    }
}
