<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
function requireAdmin(bool $allowPasswordChange = false): void {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    if (empty($_SESSION['admin_id'])) redirect('admin/login.php');
    if (time() - (int)($_SESSION['admin_last_seen'] ?? 0) > ADMIN_IDLE_TIMEOUT) { session_unset(); session_destroy(); redirect('admin/login.php?expired=1'); }
    $_SESSION['admin_last_seen'] = time();
    if (!$allowPasswordChange && !empty($_SESSION['must_change_password'])) redirect('admin/change-password.php');
}

