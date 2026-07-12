<?php
require_once __DIR__ . '/../token.php';
require_once __DIR__ . '/../mailer.php';

$action = $_GET['action'] ?? '';
if ($action === 'register')          doRegister();
elseif ($action === 'login')         doLogin();
elseif ($action === 'admin_login')   doAdminLogin();
elseif ($action === 'logout')        doLogout();
elseif ($action === 'me')            doMe();
elseif ($action === 'verify_email')  doVerifyEmail();
else fail('Unknown action.', 404);

// ── Register ──────────────────────────────────────────────────
function doRegister(): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $first   = trim($b['first_name'] ?? '');
    $last    = trim($b['last_name']  ?? '');
    $email   = strtolower(trim($b['email'] ?? ''));
    $pass    = $b['password'] ?? '';
    $phone   = trim($b['phone'] ?? '');
    $address = trim($b['address'] ?? '');

    if (!$first || !$last || !$email || !$pass || !$address)
        fail('First name, last name, email, password, and address are required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        fail('Invalid email.');
    // ✅ REPLACE WITH THIS:
if (strlen($pass) < 8)
    fail('Password must be at least 8 characters.');
if (!preg_match('/[A-Z]/', $pass))
    fail('Password must contain at least 1 uppercase letter.');
if (!preg_match('/[a-z]/', $pass))
    fail('Password must contain at least 1 lowercase letter.');
if (!preg_match('/[0-9]/', $pass))
    fail('Password must contain at least 1 number.');
if (!preg_match('/[\W_]/', $pass))
    fail('Password must contain at least 1 special character (e.g. !@#$%^&*).');

    $pdo = db();
    $chk = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $chk->execute([$email]);
    if ($chk->fetch()) fail('Email already registered.');

    $hash = password_hash($pass, PASSWORD_BCRYPT);
    $pdo->prepare('INSERT INTO users (first_name,last_name,email,password_hash,phone,address) VALUES (?,?,?,?,?,?)')
        ->execute([$first, $last, $email, $hash, $phone, $address]);
    $uid = (int)$pdo->lastInsertId();

    // Generate verification token
    $verifyToken = bin2hex(random_bytes(32));
    $expiresAt   = date('Y-m-d H:i:s', strtotime('+24 hours'));
    $pdo->prepare('INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?,?,?)')
        ->execute([$uid, $verifyToken, $expiresAt]);

    // Send verification email
    $protocol   = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host       = $_SERVER['HTTP_HOST'];
    $verifyLink = $protocol . '://' . $host . BASE_PATH . 'backend/api/auth.php?action=verify_email&token=' . $verifyToken;
    sendMail(
        $email,
        $first . ' ' . $last,
        'Verify your Coffee Chapters email',
        verificationEmailHTML($first, $verifyLink)
    );

    ok([], 'Account created! Please check your email to verify your account before signing in.');
}

// ── Customer Login ────────────────────────────────────────────
function doLogin(): void {
    $b     = json_decode(file_get_contents('php://input'), true) ?? [];
    $email = strtolower(trim($b['email'] ?? ''));
    $pass  = $b['password'] ?? '';
    if (!$email || !$pass) fail('Email and password required.');

    $s = db()->prepare('SELECT * FROM users WHERE email=?');
    $s->execute([$email]);
    $u = $s->fetch();
    if (!$u || !password_verify($pass, $u['password_hash']))
        fail('Wrong email or password.', 401);

    // Block unverified users
    if (!$u['is_verified'])
        fail('Please verify your email before signing in. Check your inbox for the verification link.');

    $token = create_token($u['id'], null, 'customer');
    unset($u['password_hash']);
    ok(['token' => $token, 'user' => $u], 'Signed in.');
}

// ── Admin Login ───────────────────────────────────────────────
function doAdminLogin(): void {
    $b     = json_decode(file_get_contents('php://input'), true) ?? [];
    $email = strtolower(trim($b['email'] ?? ''));
    $pass  = $b['password'] ?? '';
    if (!$email || !$pass) fail('Email and password required.');

    $s = db()->prepare('SELECT * FROM admins WHERE email=?');
    $s->execute([$email]);
    $a = $s->fetch();
    if (!$a || !password_verify($pass, $a['password_hash']))
        fail('Wrong admin credentials.', 401);

    $token = create_token(null, $a['id'], $a['role']);
    unset($a['password_hash']);
    ok(['token' => $token, 'admin' => $a], 'Admin signed in.');
}

// ── Logout ────────────────────────────────────────────────────
function doLogout(): void {
    $t = read_token();
    if ($t) db()->prepare('DELETE FROM auth_tokens WHERE token=?')->execute([$t]);
    ok([], 'Logged out.');
}

// ── Me ────────────────────────────────────────────────────────
function doMe(): void {
    $row = validate_token();
    if (!$row) fail('Not authenticated.', 401);

    if ($row['role'] === 'customer' && $row['user_id']) {
        $s = db()->prepare('SELECT id,first_name,last_name,email,phone,address,avatar_url,bio,created_at FROM users WHERE id=?');
        $s->execute([$row['user_id']]);
        $user = $s->fetch();
        if ($user) ok(['type' => 'customer', 'user' => $user]);
        else fail('User not found.', 404);
    }

    if (in_array($row['role'], ['admin', 'cashier', 'superadmin']) && $row['admin_id']) {
        $s = db()->prepare('SELECT id,name,email,role FROM admins WHERE id=?');
        $s->execute([$row['admin_id']]);
        $admin = $s->fetch();
        if ($admin) ok(['type' => 'admin', 'admin' => $admin]);
        else fail('Admin not found.', 404);
    }

    fail('Invalid token.', 401);
}

// ── Verify Email ──────────────────────────────────────────────
function doVerifyEmail(): void {
    $token = trim($_GET['token'] ?? '');
    if (!$token) fail('Invalid token.');

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT * FROM email_verifications WHERE token=?');
    $stmt->execute([$token]);
    $row  = $stmt->fetch();

    if (!$row)
        fail('Invalid or already used verification link.');
    if (strtotime($row['expires_at']) < time())
        fail('This verification link has expired. Please register again.');

    // Mark user as verified
    $pdo->prepare('UPDATE users SET is_verified=1 WHERE id=?')
        ->execute([$row['user_id']]);

    // Delete token so it cannot be reused
    $pdo->prepare('DELETE FROM email_verifications WHERE token=?')
        ->execute([$token]);

    // Redirect to signin with success flag
    header('Location: ' . BASE_PATH . 'signin.html?verified=1');
    exit;
}