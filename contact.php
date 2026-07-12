<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../mailer.php';
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? 'send';

if ($action === 'send')   doSend();
elseif ($action === 'list')   doList();
elseif ($action === 'delete') doDelete();
else fail('Unknown action.', 404);

function doSend(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed.', 405);

    $b     = json_decode(file_get_contents('php://input'), true) ?? [];
    $name  = trim($b['name']    ?? '');
    $email = trim($b['email']   ?? '');
    $msg   = trim($b['message'] ?? '');

    if (!$name)                                          fail('Name is required.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))      fail('A valid email is required.');
    if (strlen($msg) < 5)                                fail('Message is too short.');
    if (strlen($msg) > 2000)                             fail('Message is too long (max 2000 characters).');

    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        name       VARCHAR(150) NOT NULL,
        email      VARCHAR(191) NOT NULL,
        message    TEXT NOT NULL,
        is_read    TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)')
        ->execute([$name, $email, $msg]);

    sendMail(MAIL_USERNAME, 'Coffee Chapters', "New contact message from $name", contactEmailHTML($name, $email, $msg));
    sendMail($email, $name, 'We received your message — Coffee Chapters', contactReplyHTML($name));

    ok([], 'Message sent! We\'ll get back to you soon.');
}

function doList(): void {
    require_admin();
    $pdo = db();

    // Ensure table exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(191) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page - 1) * $limit;

    $total = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
    $unread = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

    $rows = $pdo->prepare('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $rows->execute([$limit, $offset]);

    ok([
        'messages'    => $rows->fetchAll(),
        'total'       => $total,
        'unread'      => $unread,
        'page'        => $page,
        'total_pages' => max(1, ceil($total / $limit))
    ]);
}

function doDelete(): void {
    require_admin();
    $b  = json_decode(file_get_contents('php://input'), true) ?? [];
    $id = (int)($b['id'] ?? 0);
    if (!$id) fail('ID required.');
    db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    ok([], 'Message deleted.');
}

function contactEmailHTML(string $name, string $email, string $msg): string {
    $msgHtml = nl2br(htmlspecialchars($msg));
    return <<<HTML
    <!DOCTYPE html><html><head><meta charset="UTF-8"></head>
    <body style="margin:0;padding:0;background:#f5f0eb;font-family:'Helvetica Neue',Arial,sans-serif">
      <div style="max-width:520px;margin:40px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08)">
        <div style="background:#2f3133;padding:32px;text-align:center">
          <h1 style="margin:0;color:#fff;font-size:22px;font-weight:400;letter-spacing:1px">Coffee Chapters</h1>
          <p style="margin:6px 0 0;color:#c49a6c;font-size:12px;letter-spacing:2px;text-transform:uppercase">New Contact Message</p>
        </div>
        <div style="padding:32px 36px">
          <table style="width:100%;font-size:14px;color:#444;border-collapse:collapse">
            <tr><td style="padding:6px 0;color:#888;width:80px">From</td><td style="padding:6px 0;font-weight:600;color:#2f3133">$name</td></tr>
            <tr><td style="padding:6px 0;color:#888">Email</td><td style="padding:6px 0"><a href="mailto:$email" style="color:#c49a6c">$email</a></td></tr>
          </table>
          <hr style="border:none;border-top:1px solid #f0e9e0;margin:18px 0">
          <p style="font-size:13px;color:#888;margin:0 0 8px;text-transform:uppercase;letter-spacing:1px">Message</p>
          <p style="font-size:15px;color:#2f3133;line-height:1.7;margin:0">$msgHtml</p>
        </div>
        <div style="background:#f5f0eb;padding:16px 36px;text-align:center;font-size:12px;color:#aaa">Sent via the Coffee Chapters website contact form.</div>
      </div>
    </body></html>
    HTML;
}

function contactReplyHTML(string $name): string {
    return <<<HTML
    <!DOCTYPE html><html><head><meta charset="UTF-8"></head>
    <body style="margin:0;padding:0;background:#f5f0eb;font-family:'Helvetica Neue',Arial,sans-serif">
      <div style="max-width:520px;margin:40px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.08)">
        <div style="background:#2f3133;padding:32px;text-align:center">
          <h1 style="margin:0;color:#fff;font-size:22px;font-weight:400">Coffee Chapters</h1>
          <p style="margin:6px 0 0;color:#c49a6c;font-size:12px;letter-spacing:2px;text-transform:uppercase">Thank You!</p>
        </div>
        <div style="padding:36px 40px">
          <p style="color:#2f3133;font-size:16px;margin:0 0 12px">Hi <strong>$name</strong>,</p>
          <p style="color:#666;font-size:14px;line-height:1.7;margin:0 0 24px">Thanks for reaching out! We've received your message and will get back to you as soon as we can — usually within 1–2 business days.</p>
        </div>
        <div style="background:#f5f0eb;padding:16px 36px;text-align:center;font-size:12px;color:#aaa">© 2025 Coffee Chapters. All rights reserved.</div>
      </div>
    </body></html>
    HTML;
}
