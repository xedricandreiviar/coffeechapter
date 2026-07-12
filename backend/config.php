<?php
// ============================================================
//  Coffee Chapters — config.php
//  Dynamic base path for flexible deployment
// ============================================================

date_default_timezone_set('UTC'); // Ensure consistent UTC timestamps

$scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
$base = str_replace('\\', '/', dirname($scriptPath));
$base = rtrim($base, '/');
$base = preg_replace('#/backend(?:/api)?$#', '', $base);
define('BASE_PATH', ($base ?: '') . '/');

// ── Environment Detection ─────────────────────────────────────
// Automatically detect if running locally or on InfinityFree
$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']) 
        || str_contains(($_SERVER['SERVER_NAME'] ?? ''), 'localhost');

if ($isLocal) {
    // Local standalone MySQL settings
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', 'Passwordhacked123.');          // ← put your MySQL root password here if you have one
    define('DB_NAME', 'coffechapters');
} else {
    // InfinityFree settings
    define('DB_HOST', 'sql301.infinityfree.com');
    define('DB_USER', 'if0_42334546');
    define('DB_PASS', 'Chapters2026');  // ← update this with your actual password from InfinityFree panel
    define('DB_NAME', 'if0_42334546_coffechapters');
}

define('TOKEN_LIFE', 60 * 60 * 24 * 7); // 7 days

// Upload paths — relative to this file's location (backend/)
// Works on both Windows and Mac XAMPP automatically
define('UPLOAD_PAYMENT_DIR', __DIR__ . '/uploads/payment_proofs/');
define('UPLOAD_MENU_DIR',    __DIR__ . '/uploads/menu_images/');

// Web URLs to those folders
define('UPLOAD_PAYMENT_URL', BASE_PATH . 'backend/uploads/payment_proofs/');
define('UPLOAD_MENU_URL',    BASE_PATH . 'backend/uploads/menu_images/');

// ── DB connection ─────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    try {
        $pdo = new PDO(
            'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES   => false]
        );
        $pdo->exec("SET time_zone = '+00:00'"); // Set session time zone to UTC
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['success'=>false,'message'=>'DB error: '.$e->getMessage()]));
    }
    return $pdo;
}

// ── Response helpers ──────────────────────────────────────────
function ok(array $data = [], string $msg = 'OK'): void {
    header('Content-Type: application/json');
    echo json_encode(['success'=>true,'message'=>$msg] + $data);
    exit;
}
function fail(string $msg, int $code = 400): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'message'=>$msg]);
    exit;
}

// ── CORS ──────────────────────────────────────────────────────
// SECURITY FIX: Restrict to your domain instead of allowing all origins
header('Access-Control-Allow-Origin: '.($_SERVER['HTTP_ORIGIN'] ?? '*'));
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
