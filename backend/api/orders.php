<?php
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? '';
if ($action === 'place')         doPlace();
elseif ($action === 'my')        doMy();
elseif ($action === 'list')      doList();
elseif ($action === 'update')    doUpdate();
else fail('Unknown action.', 404);

// ── Customer: Place Order ─────────────────────────────────────
// Sent as multipart/form-data (has file upload), items as JSON string
function doPlace(): void {
    $uid     = require_customer();
    $name    = trim($_POST['customer_name']    ?? '');
    $addr    = trim($_POST['delivery_address'] ?? '');
    $isDiffAddr = (int)($_POST['is_different_address'] ?? 0);
    $delArea = trim($_POST['delivery_area'] ?? '');
    $delFee  = (float)($_POST['delivery_fee'] ?? 0);
    $taxRate = (float)($_POST['tax_rate'] ?? 0.12);
    $discount = (float)($_POST['discount_amount'] ?? 0);
    $method  = strtolower(trim($_POST['payment_method'] ?? 'gcash'));
    $ref     = trim($_POST['gcash_reference'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');
    $items   = json_decode($_POST['items'] ?? '[]', true) ?: [];

    if (!$name)         fail('Customer name required.');
    if (!$addr)         fail('Delivery address required.');
    if (empty($items))  fail('Cart is empty.');
    if ($method === 'gcash' && !$ref) fail('GCash reference required.');
    if (!$delArea) $delArea = detect_delivery_area($addr);
    if ($delArea === 'Outside NCR' && $delFee <= 0) $delFee = 50;

    // Save payment proof
    $proofFile = save_upload('payment_proof', UPLOAD_PAYMENT_DIR);
    $proofUrl  = $proofFile ? UPLOAD_PAYMENT_URL.$proofFile : '';

    // Calculate subtotal
    $subtotal = 0;
    foreach ($items as $item)
        $subtotal += (float)($item['unit_price'] ?? 0) * max(1,(int)($item['quantity'] ?? 1));

    // Calculate total with tax, delivery fee, and discount
    $taxAmount = $subtotal * $taxRate;
    $total = $subtotal + $taxAmount + $delFee - $discount;

    $pdo  = db();
    $code = order_code();
    $pdo->prepare('INSERT INTO orders
        (order_code,user_id,customer_name,delivery_address,is_different_address,delivery_area,delivery_fee,tax_rate,discount_amount,total_amount,payment_method,gcash_reference,payment_proof,notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$code,$uid,$name,$addr,$isDiffAddr,$delArea,$delFee,$taxRate,$discount,$total,$method,$ref,$proofUrl,$notes]);
    $oid = (int)$pdo->lastInsertId();

    $si = $pdo->prepare('INSERT INTO order_items
        (order_id,item_name,base_name,unit_price,quantity,size,shot,sweetness,milk)
        VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($items as $item) {
        $si->execute([
            $oid,
            $item['item_name']  ?? '',
            $item['base_name']  ?? '',
            (float)($item['unit_price'] ?? 0),
            max(1,(int)($item['quantity'] ?? 1)),
            $item['size']      ?? '',
            $item['shot']      ?? '',
            $item['sweetness'] ?? '',
            $item['milk']      ?? '',
        ]);
    }

    // Decrement inventory after successful order placement
    try {
        $inventoryData = ['items' => $items];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, BASE_PATH . 'backend/api/inventory.php?action=decrement');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($inventoryData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . ($_SERVER['HTTP_AUTHORIZATION'] ?? '')
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
        curl_close($ch);
    } catch (Exception $e) {
        // Log error but don't fail the order
        error_log('Inventory decrement failed: ' . $e->getMessage());
    }

    // ── Send receipt email ────────────────────────────────────
    try {
        require_once __DIR__ . '/../mailer.php';

        $userRow = $pdo->prepare('SELECT email, first_name, last_name FROM users WHERE id = ?');
        $userRow->execute([$uid]);
        $user = $userRow->fetch();

       if ($user && $user['email']) {
            $emailItems = $pdo->prepare('SELECT item_name, quantity, unit_price FROM order_items WHERE order_id = ?');
            $emailItems->execute([$oid]);
            $emailItemRows = $emailItems->fetchAll(PDO::FETCH_ASSOC);

            $taxAmount = $subtotal * $taxRate;
            $htmlBody  = orderReceiptHTML(
                $name, $code, $emailItemRows,
                number_format($subtotal, 2),
                number_format($taxAmount, 2),
                number_format($delFee, 2),
                number_format($discount, 2),
                number_format($total, 2),
                $method, $addr
            );
            $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            sendMail($user['email'], $fullName ?: $name, "Your Coffee Chapters Order - $code", $htmlBody);
        }          // ← closes if($user)

    } catch (Exception $e) {
        error_log('Receipt email failed: ' . $e->getMessage());
    }              // ← closes try/catch email block

    ok(['order_id' => $oid, 'order_code' => $code, 'total' => $total], 'Order placed!');
}                  // ← closes doPlace()

function detect_delivery_area(string $address): string {
    $addr = strtolower($address);
    if (strpos($addr, 'outside ncr') !== false || strpos($addr, 'outside metro manila') !== false) {
        return 'Outside NCR';
    }
    $ncrKeywords = [
        'metro manila','ncr','manila','quezon city','caloocan','las pinas','las piñas',
        'makati','malabon','mandaluyong','marikina','muntinlupa','navotas','paranaque',
        'parañaque','pasay','pasig','pateros','san juan','taguig','valenzuela'
    ];
    foreach ($ncrKeywords as $keyword) {
        if (strpos($addr, $keyword) !== false) return 'Metro Manila / NCR';
    }
    return 'Outside NCR';
}

// ── Customer: My Orders ───────────────────────────────────────
function doMy(): void {
    $uid    = require_customer();
    $status = $_GET['status'] ?? '';
    $page   = max(1,(int)($_GET['page'] ?? 1));
    $limit  = 10;
    $offset = ($page-1)*$limit;

    $where  = ['o.user_id=?']; $p = [$uid];
    if ($status) { $where[] = 'o.status=?'; $p[] = $status; }
    $w = implode(' AND ',$where);

    $pdo = db();
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $w");
    $cnt->execute($p);
    $total = (int)$cnt->fetchColumn();

    $s = $pdo->prepare("SELECT o.id,o.order_code,o.status,o.total_amount,o.payment_method,o.created_at,
        f.rating,f.comment AS feedback_comment
        FROM orders o LEFT JOIN feedback f ON f.order_id=o.id
        WHERE $w ORDER BY o.created_at DESC LIMIT ? OFFSET ?");
    $p[] = $limit; $p[] = $offset;
    $s->execute($p);
    $orders = $s->fetchAll();

    foreach ($orders as &$ord) {
        $si = $pdo->prepare('SELECT item_name,quantity,unit_price FROM order_items WHERE order_id=?');
        $si->execute([$ord['id']]);
        $ord['items'] = $si->fetchAll();
    }
    ok(['orders'=>$orders,'total'=>$total,'page'=>$page,'total_pages'=>ceil($total/$limit)]);
}

// ── Admin: List All Orders ────────────────────────────────────
function doList(): void {
    require_admin();
    $status = $_GET['status'] ?? '';
    $search = trim($_GET['search'] ?? '');
    $page   = max(1,(int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page-1)*$limit;

    $where = ['1=1']; $p = [];
    if ($status) { $where[] = 'o.status=?'; $p[] = $status; }
    if ($search) {
        $where[] = '(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.delivery_address LIKE ? OR o.delivery_area LIKE ?)';
        $p[] = "%$search%"; $p[] = "%$search%"; $p[] = "%$search%"; $p[] = "%$search%";
    }
    $w = implode(' AND ',$where);

    $pdo = db();
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $w");
    $cnt->execute($p);
    $total = (int)$cnt->fetchColumn();

    $s = $pdo->prepare("SELECT o.*,u.email AS customer_email
        FROM orders o LEFT JOIN users u ON u.id=o.user_id
        WHERE $w ORDER BY o.created_at DESC LIMIT ? OFFSET ?");
    $p[] = $limit; $p[] = $offset;
    $s->execute($p);
    $orders = $s->fetchAll();

    foreach ($orders as &$ord) {
        $si = $pdo->prepare('SELECT * FROM order_items WHERE order_id=?');
        $si->execute([$ord['id']]);
        $ord['items'] = $si->fetchAll();
    }
    ok(['orders'=>$orders,'total'=>$total,'page'=>$page,'total_pages'=>ceil($total/$limit)]);
}

// ── Admin: Update Status ──────────────────────────────────────
function doUpdate(): void {
    require_admin();
    $b      = json_decode(file_get_contents('php://input'),true) ?? [];
    $id     = (int)($b['order_id'] ?? 0);
    $status = $b['status'] ?? '';
    $valid  = ['pending','preparing','completed','cancelled'];
    if (!$id || !in_array($status,$valid)) fail('Invalid order ID or status.');
    db()->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status,$id]);
    ok([], "Marked as $status.");
}