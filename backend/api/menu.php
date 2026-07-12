<?php
require_once __DIR__ . '/../token.php';

$action = $_GET['action'] ?? '';
if ($action === 'list')     doList();
elseif ($action === 'create')  doCreate();
elseif ($action === 'update')  doUpdate();
elseif ($action === 'delete')  doDelete();
elseif ($action === 'toggle')  doToggle();
else fail('Unknown action.',404);

function doList(): void {
    $pdo  = db();
    $cats = $pdo->query('SELECT id,name FROM menu_categories ORDER BY sort_order')->fetchAll();
    foreach ($cats as &$cat) {
        $s = $pdo->prepare('SELECT id,category_id,name,description,base_price,image_url,is_available,is_beverage FROM menu_items WHERE category_id=? ORDER BY sort_order,name');
        $s->execute([$cat['id']]);
        $cat['items'] = $s->fetchAll();
    }
    ok(['categories'=>$cats]);
}

function doCreate(): void {
    require_superadmin();
    $name    = trim($_POST['name']        ?? '');
    $catId   = (int)($_POST['category_id'] ?? 0);
    $price   = (float)($_POST['base_price'] ?? 0);
    $desc    = trim($_POST['description'] ?? '');
    $isBev   = (int)($_POST['is_beverage'] ?? 1);

    if (!$name||!$catId||$price<=0) fail('Name, category, and price required.');

    $file = save_upload('image', UPLOAD_MENU_DIR);
    $url  = $file ? UPLOAD_MENU_URL.$file : '';

    db()->prepare('INSERT INTO menu_items (category_id,name,description,base_price,image_url,is_beverage) VALUES (?,?,?,?,?,?)')
       ->execute([$catId,$name,$desc,$price,$url,$isBev]);
    ok(['id'=>(int)db()->lastInsertId()],'Item created.');
}

function doUpdate(): void {
    require_superadmin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('Item ID required.');

    $sets=[]; $p=[];
    foreach (['name','description','base_price','category_id'] as $f) {
        if (isset($_POST[$f])&&$_POST[$f]!=='') { $sets[]="$f=?"; $p[]=trim($_POST[$f]); }
    }
    if (isset($_POST['is_available'])) { $sets[]='is_available=?'; $p[]=(int)$_POST['is_available']; }

    $file = save_upload('image', UPLOAD_MENU_DIR);
    if ($file) { $sets[]='image_url=?'; $p[]=UPLOAD_MENU_URL.$file; }

    if (!$sets) fail('Nothing to update.');
    $p[]=$id;
    db()->prepare('UPDATE menu_items SET '.implode(',',$sets).' WHERE id=?')->execute($p);
    ok([],'Item updated.');
}

function doDelete(): void {
    require_superadmin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('Item ID required.');
    db()->prepare('DELETE FROM menu_items WHERE id=?')->execute([$id]);
    ok([],'Item deleted.');
}

function doToggle(): void {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('Item ID required.');
    db()->prepare('UPDATE menu_items SET is_available=NOT is_available WHERE id=?')->execute([$id]);
    ok([],'Toggled.');
}
