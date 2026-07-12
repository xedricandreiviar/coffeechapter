<?php
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? '';
if ($action === 'get')           doGet();
elseif ($action === 'update')    doUpdate();
elseif ($action === 'most_ordered') doMostOrdered();
elseif ($action === 'favorites') doFavorites();
else fail('Unknown action.',404);

function doGet(): void {
    $uid = require_customer();
    $pdo = db();

    $s = $pdo->prepare('SELECT id,first_name,last_name,email,phone,address,avatar_url,bio,created_at FROM users WHERE id=?');
    $s->execute([$uid]);
    $user = $s->fetch();

    $st = $pdo->prepare('SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount),0) AS total_spent FROM orders WHERE user_id=? AND status!="cancelled"');
    $st->execute([$uid]);
    $user['stats'] = $st->fetch();

    ok(['profile'=>$user]);
}

function doUpdate(): void {
    $uid  = require_customer();
    $b    = json_decode(file_get_contents('php://input'),true) ?? [];
    $sets = []; $p = [];

    foreach (['first_name','last_name','phone','address','bio'] as $f) {
        if (isset($b[$f])) { $sets[] = "$f=?"; $p[] = trim($b[$f]); }
    }
    if (!empty($b['new_password'])) {
        if (strlen($b['new_password']) < 8) fail('Password must be 8+ characters.');
        $row = db()->prepare('SELECT password_hash FROM users WHERE id=?');
        $row->execute([$uid]);
        $hash = $row->fetchColumn();
        if (!password_verify($b['current_password'] ?? '', $hash)) fail('Current password wrong.');
        $sets[] = 'password_hash=?'; $p[] = password_hash($b['new_password'], PASSWORD_BCRYPT);
    }
    if (!$sets) fail('Nothing to update.');
    $p[] = $uid;
    db()->prepare('UPDATE users SET '.implode(',',$sets).' WHERE id=?')->execute($p);
    ok([],'Profile updated.');
}

function doMostOrdered(): void {
    $uid = require_customer();
    $s   = db()->prepare(
        'SELECT oi.base_name, SUM(oi.quantity) AS times_ordered
         FROM order_items oi JOIN orders o ON o.id=oi.order_id
         WHERE o.user_id=? AND o.status!="cancelled"
         GROUP BY oi.base_name ORDER BY times_ordered DESC LIMIT 5'
    );
    $s->execute([$uid]);
    ok(['most_ordered'=>$s->fetchAll()]);
}

function doFavorites(): void {
    $uid = require_customer();
    $s   = db()->prepare(
        'SELECT o.id,o.order_code,o.total_amount,o.created_at,f.rating,f.comment
         FROM orders o JOIN feedback f ON f.order_id=o.id
         WHERE o.user_id=? AND f.rating=5
         ORDER BY o.created_at DESC'
    );
    $s->execute([$uid]);
    $favs = $s->fetchAll();
    $pdo  = db();
    foreach ($favs as &$fav) {
        $si = $pdo->prepare('SELECT item_name,quantity FROM order_items WHERE order_id=?');
        $si->execute([$fav['id']]);
        $fav['items'] = $si->fetchAll();
    }
    ok(['favorites'=>$favs]);
}