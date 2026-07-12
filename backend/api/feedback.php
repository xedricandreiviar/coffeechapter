<?php
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? '';
if ($action === 'submit') doSubmit();
elseif ($action === 'list') doList();
else fail('Unknown action.',404);

function doSubmit(): void {
    $uid     = require_customer();
    $b       = json_decode(file_get_contents('php://input'),true) ?? [];
    $orderId = (int)($b['order_id'] ?? 0);
    $rating  = (int)($b['rating']   ?? 0);
    $comment = trim($b['comment']   ?? '');

    if (!$orderId)              fail('Order ID required.');
    if ($rating<1||$rating>5)  fail('Rating must be 1-5.');

    $pdo = db();
    $chk = $pdo->prepare('SELECT id,user_id,status FROM orders WHERE id=?');
    $chk->execute([$orderId]);
    $order = $chk->fetch();
    if (!$order)                        fail('Order not found.',404);
    if ((int)$order['user_id']!==$uid)  fail('Not your order.',403);
    if ($order['status']!=='completed') fail('Can only rate completed orders.');

    $dup = $pdo->prepare('SELECT id FROM feedback WHERE order_id=?');
    $dup->execute([$orderId]);
    if ($dup->fetch()) fail('Already rated this order.');

    $pdo->prepare('INSERT INTO feedback (order_id,user_id,rating,comment) VALUES (?,?,?,?)')
        ->execute([$orderId,$uid,$rating,$comment]);
    ok([],'Feedback submitted!');
}

function doList(): void {
    require_admin();
    $page   = max(1,(int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page-1)*$limit;

    $pdo   = db();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn();
    $s     = $pdo->prepare(
        'SELECT f.id,f.rating,f.comment,f.created_at,o.order_code,o.customer_name,o.total_amount
         FROM feedback f JOIN orders o ON o.id=f.order_id
         ORDER BY f.created_at DESC LIMIT ? OFFSET ?'
    );
    $s->execute([$limit,$offset]);
    ok(['feedback'=>$s->fetchAll(),'total'=>$total,'page'=>$page,'total_pages'=>ceil($total/$limit)]);
}
