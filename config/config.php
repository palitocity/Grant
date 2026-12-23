<?php
declare(strict_types=1);

const APP_NAME = 'socialfedgovgrant.com';
const CONTACT_PHONE = '+14042466809';
const CONTACT_EMAIL = 'contact@socialfedgovgrant.com';
const SUPPORT_EMAIL = 'support@socialfedgovgrant.com';
const APP_ENV = 'production';
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
const ADMIN_IDLE_TIMEOUT = 1800;
const LOGIN_MAX_ATTEMPTS = 4;
const LOGIN_LOCK_SECONDS = 300;

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/logs/php-error.log');
session_set_cookie_params([
    'lifetime' => 0, 'path' => '/', 'secure' => $https,
    'httponly' => true, 'samesite' => 'Lax'
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; font-src 'self' https://cdnjs.cloudflare.com; frame-src https://www.youtube-nocookie.com https://player.vimeo.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
if ($https) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');

define('ROOT_PATH', dirname(__DIR__));
define('BASE_URL', rtrim(getenv('APP_URL') ?: ('http' . ($https ? 's' : '') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/'));
define('IDENTITY_STORAGE', getenv('IDENTITY_STORAGE') ?: ROOT_PATH . '/storage/identity');
