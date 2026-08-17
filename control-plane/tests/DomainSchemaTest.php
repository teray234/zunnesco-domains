<?php
/**
 * Package schema tests runnable without phpunit:
 *   php tests/DomainSchemaTest.php
 *
 * Feature tests (idempotent register) require Composer:
 *   composer install && php artisan test
 */

if (php_sapi_name() !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
passthru('php '.escapeshellarg($root.'/../tests/test-schema.php'), $code);
exit($code);
