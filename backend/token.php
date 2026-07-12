<?php
// ============================================================
//  token.php — token creation & validation
//  Included by every API file
// ============================================================
require_once __DIR__ . '/config.php';

// ── Create and store a token ──────────────────────────────────
function create_token(?int $userId = null, ?int $adminId = null, string $role = 'customer'): string {
    $token = bin2hex(random_bytes(32));
    $exp   = gmdate('Y-m-d H:i:s', time() + TOKEN_LIFE);
    try {
        db()->prepare('INSERT INTO auth_tokens (token,user_id,admin_id,role,expires_at) VALUES (?,?,?,?,?)')
           ->execute([$token, $userId, $adminId, $role, $exp]);
    } catch (Exception $e) {
        error_log('Token creation failed');
        return '';
    }
    return $token;
}

// ── Read token from Authorization header ──────────────────────
function read_token(): ?string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if (!$h && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (!empty($headers['Authorization'])) {
            $h = $headers['Authorization'];
        } elseif (!empty($headers['authorization'])) {
            $h = $headers['authorization'];
        }
    }

    if (!$h) {
        $h = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $h;
    }

    if (preg_match('/Bearer\s+(\S+)/i', $h, $m)) {
        return $m[1];
    }
    return null;
}

// ── Validate token, return row or null ───────────────────────
function validate_token(): ?array {
    $t = read_token();
    if (!$t) {
        return null;
    }
    try {
        $s = db()->prepare('SELECT * FROM auth_tokens WHERE token=? AND expires_at > UTC_TIMESTAMP()');
        $s->execute([$t]);
        $row = $s->fetch();
        if ($row) {
            return $row;
        } else {
            return null;
        }
    } catch (Exception $e) {
        error_log('Token validation error: ' . $e->getMessage());
        return null;
    }
}

// ── Guards ────────────────────────────────────────────────────
function require_customer(): int {
    $row = validate_token();
    if (!$row || $row['role'] !== 'customer' || !$row['user_id'])
        fail('Please sign in to continue.', 401);
    return (int)$row['user_id'];
}

function require_admin(): array {
    $row = validate_token();
    if (!$row || !in_array($row['role'], ['admin','cashier']) || !$row['admin_id'])
        fail('Admin login required.', 401);
    return ['id' => (int)$row['admin_id'], 'role' => $row['role']];
}

function require_superadmin(): int {
    $a = require_admin();
    if ($a['role'] !== 'admin') fail('Super-admin required.', 403);
    return $a['id'];
}

// ── File upload ───────────────────────────────────────────────
function save_upload(string $field, string $dir): string {
    if (empty($_FILES[$field]['tmp_name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK)
        return '';
    // Validate file size (5MB limit)
    if ($_FILES[$field]['size'] > 5242880) 
        return '';
    // Use finfo instead of deprecated mime_content_type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES[$field]['tmp_name']);
    finfo_close($finfo);
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($mime, $allowed)) return '';
    $ext  = pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION);
    $name = uniqid('cc_',true).'.'.strtolower($ext);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    move_uploaded_file($_FILES[$field]['tmp_name'], $dir.$name);
    return $name;
}

// ── Unique order code ─────────────────────────────────────────
function order_code(): string {
    do {
        // Use secure random_bytes instead of weak uniqid()
        $c = 'CC-'.strtoupper(bin2hex(random_bytes(5)));
        $r = db()->prepare('SELECT id FROM orders WHERE order_code=?');
        $r->execute([$c]);
    } while ($r->fetch());
    return $c;
}
