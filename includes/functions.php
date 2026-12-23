<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Invalid or expired request.'); } }
function flash(string $type, string $message): void { $_SESSION['flash'][] = [$type, $message]; }
function pull_flashes(): array { $v = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $v; }
function post(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }
function valid_enum(string $value, array $allowed, string $default): string { return in_array($value, $allowed, true) ? $value : $default; }
function status_class(string $status): string { return match ($status) { 'Approved','Awarded','Completed','Verified' => 'success', 'Rejected','Failed Verification' => 'danger', 'Under Review','In Review','Processing' => 'warning', default => 'primary' }; }
function public_name(string $first, string $last): string { return trim($first . ' ' . (mb_substr($last, 0, 1) ? mb_substr($last, 0, 1) . '.' : '')); }
function audit(?int $adminId, string $action, ?string $entity = null, ?int $entityId = null): void {
    $stmt = db()->prepare('INSERT INTO admin_audit_logs (admin_id,action,entity_type,entity_id,ip_hash,user_agent) VALUES (?,?,?,?,?,?)');
    $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . (getenv('APP_KEY') ?: 'change-me'));
    $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $stmt->bind_param('ississ', $adminId, $action, $entity, $entityId, $ip, $ua); $stmt->execute();
}
function notify_admins(string $type, string $title, string $message, ?string $link = null): void {
    $admins = db()->query('SELECT id FROM admins WHERE is_active=1')->fetch_all(MYSQLI_ASSOC);
    $stmt = db()->prepare('INSERT INTO admin_notifications (admin_id,type,title,message,link) VALUES (?,?,?,?,?)');
    foreach ($admins as $admin) { $id=(int)$admin['id']; $stmt->bind_param('issss',$id,$type,$title,$message,$link); $stmt->execute(); }
}
function setting(string $key, string $default = ''): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    $stmt = db()->prepare('SELECT setting_value FROM site_settings WHERE setting_key=? LIMIT 1'); $stmt->bind_param('s',$key); $stmt->execute();
    return $cache[$key] = ($stmt->get_result()->fetch_assoc()['setting_value'] ?? $default);
}
function testimonial_media(array $t): string {
    if ($t['media_path'] && $t['video_type'] === 'image') {
        return '<img class="card-img-top" src="' . e(url($t['media_path'])) . '" alt="' . e($t['person_name']) . '" loading="lazy" style="height:220px;object-fit:cover">';
    }
    if ($t['media_path']) {
        return '<video class="card-img-top" src="' . e(url($t['media_path'])) . '" controls preload="metadata" style="height:220px;width:100%;object-fit:cover"></video>';
    }
    $url = (string)($t['video_url'] ?? '');
    if ($t['video_type'] === 'youtube') {
        preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_-]{6,})/', $url, $m);
        $id = $m[1] ?? '';
        return $id ? '<div class="ratio ratio-16x9"><iframe src="https://www.youtube-nocookie.com/embed/' . e($id) . '" title="' . e($t['heading']) . '" allowfullscreen loading="lazy"></iframe></div>' : '';
    }
    if ($t['video_type'] === 'vimeo') {
        preg_match('/vimeo\.com\/(\d+)/', $url, $m);
        $id = $m[1] ?? '';
        return $id ? '<div class="ratio ratio-16x9"><iframe src="https://player.vimeo.com/video/' . e($id) . '" title="' . e($t['heading']) . '" allowfullscreen loading="lazy"></iframe></div>' : '';
    }
    return $url ? '<video class="card-img-top" src="' . e($url) . '" controls preload="metadata" style="height:220px;width:100%;object-fit:cover"></video>' : '';
}
function save_public_upload(array $file, string $kind): ?array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('The file upload failed.');
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES * 8) throw new RuntimeException('The file must be 40 MB or smaller.');
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'video/mp4' => 'mp4', 'video/webm' => 'webm'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG, WEBP images or MP4/WEBM videos are accepted.');
    $dir = ROOT_PATH . '/assets/uploads/' . $kind;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Upload storage is unavailable.');
    $name = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) throw new RuntimeException('The upload could not be saved.');
    return ['path' => 'assets/uploads/' . $kind . '/' . $name, 'is_video' => str_starts_with($mime, 'video/')];
}
function save_upload(array $file, string $kind = 'identity'): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('A document upload is required.');
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) throw new RuntimeException('The file must be 5 MB or smaller.');
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$mime]) || $allowed[$mime] !== ($ext === 'jpeg' ? 'jpg' : $ext)) throw new RuntimeException('Only valid JPG, PNG, or PDF files are accepted.');
    $dir = IDENTITY_STORAGE; if (!is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Upload storage is unavailable.');
    $name = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $name)) throw new RuntimeException('The upload could not be saved.');
    return [$name, $file['name'], $mime, (int)$file['size']];
}
