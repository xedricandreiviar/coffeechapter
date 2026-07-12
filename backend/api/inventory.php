<?php
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? '';
if ($action === 'list')     doList();
elseif ($action === 'create')  doCreate();
elseif ($action === 'update')  doUpdate();
elseif ($action === 'delete')  doDelete();
elseif ($action === 'decrement') doDecrement();
else fail('Unknown action.',404);

function doList(): void {
    require_admin();
    merge_duplicate_inventory();
    $rows = db()->query('SELECT *,IF(quantity<=low_threshold,1,0) AS is_low, IF(quantity<=critical_threshold,1,0) AS is_critical FROM inventory ORDER BY category,item_name')->fetchAll();
    ok(['inventory'=>$rows]);
}

function doCreate(): void {
    require_superadmin();
    $b = json_decode(file_get_contents('php://input'),true) ?? [];
    $name = trim($b['item_name'] ?? '');
    if (!$name) fail('Item name required.');
    $qty = max(0, (float)($b['quantity'] ?? 0));
    $pdo = db();
    $existing = $pdo->prepare('SELECT id, quantity FROM inventory WHERE LOWER(TRIM(item_name)) = LOWER(TRIM(?)) LIMIT 1');
    $existing->execute([$name]);
    $row = $existing->fetch();
    if ($row) {
        $pdo->prepare('UPDATE inventory SET quantity = quantity + ?, category = COALESCE(NULLIF(?, ""), category), unit = COALESCE(NULLIF(?, ""), unit), low_threshold = ? WHERE id = ?')
            ->execute([$qty, trim($b['category'] ?? ''), trim($b['unit'] ?? ''), (float)($b['low_threshold'] ?? 10), $row['id']]);
        ok(['id'=>(int)$row['id']],'Existing item found. Stock added instead of creating a duplicate.');
    }
    $pdo->prepare('INSERT INTO inventory (item_name,category,quantity,unit,low_threshold) VALUES (?,?,?,?,?)')
       ->execute([$name, $b['category']??'', $qty, $b['unit']??'pcs', (float)($b['low_threshold']??10)]);
    ok(['id'=>(int)$pdo->lastInsertId()],'Item added.');
}

function doUpdate(): void {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('ID required.');
    $b = json_decode(file_get_contents('php://input'),true) ?? [];
    $sets=[]; $p=[];
    foreach (['item_name','category','unit'] as $f) { if (isset($b[$f])) { $sets[]="$f=?"; $p[]=trim($b[$f]); } }
    foreach (['low_threshold'] as $f) { if (isset($b[$f])) { $sets[]="$f=?"; $p[]=(float)$b[$f]; } }
    if (isset($b['add_quantity'])) {
        $addQty = (float)$b['add_quantity'];
        if ($addQty <= 0) fail('Add quantity must be greater than zero.');
        $sets[] = 'quantity = quantity + ?';
        $p[] = $addQty;
    }
    if (!$sets) fail('Nothing to update.');
    $p[]=$id;
    db()->prepare('UPDATE inventory SET '.implode(',',$sets).' WHERE id=?')->execute($p);
    ok([],'Updated.');
}

function merge_duplicate_inventory(): void {
    $pdo = db();
    $dups = $pdo->query("SELECT LOWER(TRIM(item_name)) AS item_key, MIN(id) AS keep_id, SUM(quantity) AS total_qty, COUNT(*) AS row_count FROM inventory GROUP BY LOWER(TRIM(item_name)) HAVING COUNT(*) > 1")->fetchAll();
    foreach ($dups as $dup) {
        $pdo->prepare('UPDATE inventory SET quantity=? WHERE id=?')->execute([(float)$dup['total_qty'], (int)$dup['keep_id']]);
        $pdo->prepare('DELETE FROM inventory WHERE LOWER(TRIM(item_name))=? AND id<>?')->execute([$dup['item_key'], (int)$dup['keep_id']]);
    }
}

function doDelete(): void {
    require_superadmin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('ID required.');
    db()->prepare('DELETE FROM inventory WHERE id=?')->execute([$id]);
    ok([],'Deleted.');
}

function doDecrement(): void {
    require_customer(); // Allow customers to trigger inventory decrement on order placement
    $b = json_decode(file_get_contents('php://input'),true) ?? [];
    $items = $b['items'] ?? [];

    if (empty($items)) fail('No items to decrement.');

    $pdo = db();
    $pdo->beginTransaction();

    try {
        foreach ($items as $item) {
            $itemName = trim($item['item_name'] ?? '');
            $quantity = (float)($item['quantity'] ?? 0);

            if (!$itemName || $quantity <= 0) continue;

            // Find inventory item by name (case-insensitive partial match) with row lock to prevent race condition
            $stmt = $pdo->prepare('SELECT id, quantity FROM inventory WHERE LOWER(item_name) LIKE LOWER(?) LIMIT 1 FOR UPDATE');
            $stmt->execute(["%$itemName%"]);
            $invItem = $stmt->fetch();

            if ($invItem && $invItem['quantity'] >= $quantity) {
                $newQty = $invItem['quantity'] - $quantity;
                $pdo->prepare('UPDATE inventory SET quantity = ? WHERE id = ?')->execute([$newQty, $invItem['id']]);
            }
            // If not enough stock, we could add to a low stock alert, but for now just skip
        }

        $pdo->commit();
        ok([], 'Inventory updated.');
    } catch (Exception $e) {
        $pdo->rollBack();
        fail('Failed to update inventory: ' . $e->getMessage());
    }
}
