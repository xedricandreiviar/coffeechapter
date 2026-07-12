<?php
// Migration script for new features
require_once 'config.php';

try {
    $pdo = db();

    // Add tax and discount fields to orders
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS tax_rate DECIMAL(5,2) DEFAULT 0.12");
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00");
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_fee DECIMAL(10,2) DEFAULT 0.00");
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_area VARCHAR(100) DEFAULT 'Metro Manila / NCR'");
    $pdo->exec("ALTER TABLE orders ADD COLUMN IF NOT EXISTS is_different_address TINYINT(1) DEFAULT 0");

    // Add critical threshold to inventory
    $pdo->exec("ALTER TABLE inventory ADD COLUMN IF NOT EXISTS critical_threshold DECIMAL(10,2) DEFAULT 2");

    // Update existing inventory with critical thresholds
    $pdo->exec("UPDATE inventory SET critical_threshold = low_threshold * 0.5 WHERE critical_threshold = 2");

    // Create analytics table for monthly reports
    $pdo->exec("CREATE TABLE IF NOT EXISTS monthly_analytics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        year INT NOT NULL,
        month INT NOT NULL,
        total_orders INT DEFAULT 0,
        total_revenue DECIMAL(10,2) DEFAULT 0,
        total_tax DECIMAL(10,2) DEFAULT 0,
        total_discounts DECIMAL(10,2) DEFAULT 0,
        total_delivery_fees DECIMAL(10,2) DEFAULT 0,
        average_order_value DECIMAL(10,2) DEFAULT 0,
        top_product VARCHAR(200),
        top_product_orders INT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `year_month` (`year`, `month`)
    )");

    // Normalize public/admin category names so the database matches the visible menu.
    $categoryNames = [
        1 => ['Iced Coffee', 1],
        2 => ['Hot Coffee', 2],
        3 => ['Frappe Beverages', 3],
        4 => ['Fruit Teas', 4],
        5 => ['Meals', 5],
        6 => ['Pasta', 6],
        7 => ['Pastries', 7],
        8 => ['Holiday Flavors', 8],
    ];
    $catStmt = $pdo->prepare("INSERT INTO menu_categories (id, name, sort_order) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order)");
    foreach ($categoryNames as $id => [$name, $sort]) {
        $catStmt->execute([$id, $name, $sort]);
    }

    // Existing duplicate inventory rows are combined into the first matching item name.
    $duplicates = $pdo->query("SELECT LOWER(TRIM(item_name)) AS item_key, MIN(id) AS keep_id, SUM(quantity) AS total_qty, COUNT(*) AS row_count FROM inventory GROUP BY LOWER(TRIM(item_name)) HAVING COUNT(*) > 1")->fetchAll();
    foreach ($duplicates as $dup) {
        $pdo->prepare("UPDATE inventory SET quantity = ? WHERE id = ?")->execute([(float)$dup['total_qty'], (int)$dup['keep_id']]);
        $pdo->prepare("DELETE FROM inventory WHERE LOWER(TRIM(item_name)) = ? AND id <> ?")->execute([$dup['item_key'], (int)$dup['keep_id']]);
    }

    // Insert sample menu descriptions for items that don't have them
    $sampleDescriptions = [
        'Latte' => 'Classic espresso with steamed milk and a light layer of foam',
        'Americano' => 'Rich espresso shot with hot water',
        'Espresso' => 'Bold espresso shot',
        'Cappuccino' => 'Espresso with steamed milk and thick foam',
        'Cold Brew' => 'Cold brewed coffee served over ice',
        'Frappuccino' => 'Smooth blend of coffee and ice',
        'Tea' => 'Refreshing fruit-infused tea',
        'Croissant' => 'Freshly baked pastry',
        'Pasta' => 'Creamy pasta dish',
        'Meal' => 'Hearty meal option',
        'Brownies' => 'Chocolatey pastry square with a soft, fudgy center',
        'Sausage Bun' => 'Savory sausage tucked into a soft baked bun',
        'Blueberry Cheesecake' => 'Creamy cheesecake topped with blueberry compote',
        'Carrot Cake' => 'Moist spiced carrot cake with a smooth cream finish'
    ];

    foreach ($sampleDescriptions as $keyword => $description) {
        $stmt = $pdo->prepare("UPDATE menu_items SET description = ? WHERE name LIKE ? AND (description IS NULL OR description = '')");
        $stmt->execute([$description, "%$keyword%"]);
    }

    $productDescriptions = [
        'Iced Spanish Latte' => 'Smooth iced espresso with creamy milk and a sweet Spanish-style finish.',
        'Iced Almond Mocha' => 'Chocolate espresso over ice with almond notes and milk.',
        'Iced Strawberry Latte' => 'Iced milk latte layered with bright strawberry sweetness.',
        'Iced Tiramisu Cream Cafe' => 'Iced coffee topped with tiramisu-inspired cream.',
        'Iced Vanilla Latte' => 'Chilled espresso and milk with a soft vanilla finish.',
        'Iced Hazelnut Macchiato' => 'Layered iced macchiato with nutty hazelnut syrup.',
        'Iced Dirty Matcha' => 'Earthy matcha milk poured with a bold espresso shot.',
        'Iced Chocolate' => 'Cold chocolate drink with a creamy, cocoa-rich body.',
        'Iced Yogurt Capsule' => 'Refreshing iced yogurt drink with a tangy finish.',
        'Iced Strawberry Choco' => 'Strawberry and chocolate blended into a chilled dessert drink.',
        'Choco Java Chip Frappe' => 'Blended coffee frappe with chocolate and java chips.',
        'Oreo Frappe' => 'Creamy blended frappe with crushed Oreo cookies.',
        'Yogurt Capsule Frappe' => 'Tangy yogurt frappe blended smooth and cold.',
        'Dirty Matcha Frappe' => 'Blended matcha frappe finished with espresso depth.',
        'Hot Strawberry Latte' => 'Warm milk latte with sweet strawberry flavor.',
        'Hot Fresh Steamed Milk' => 'Comforting steamed milk served warm and silky.',
        'Hot Caramel Macchiato' => 'Warm espresso drink with milk and caramel sweetness.',
        'Hot Chocolate' => 'Classic hot cocoa with a rich, creamy taste.',
        'Hot Tiramisu Cream Cafe' => 'Warm coffee with tiramisu-style cream notes.',
        'Sour Green Apple Lemonade Fruit Tea' => 'Fruit tea with tart green apple and lemonade brightness.',
        'Apple Lemonade Fruit Tea' => 'Crisp apple fruit tea balanced with lemonade.',
        'Beef Tapa Meal' => 'Savory beef tapa meal served as a hearty rice plate.',
        'Chicken Adobo Meal' => 'Classic chicken adobo meal with comforting savory sauce.',
        'Sausage & Ham Meal' => 'Breakfast-style plate with sausage, ham, and sides.',
        'Hungarian Sausage Meal' => 'Smoky Hungarian sausage meal with a filling plate setup.',
        'Vegan Pesto' => 'Pasta tossed in herb pesto for a fresh, meat-free option.',
        'Mushroom Spaghetti' => 'Spaghetti with mushrooms in a savory, comforting sauce.',
        'Creamy Carbonara' => 'Rich carbonara pasta with a creamy, savory sauce.',
        'Alfredo Pasta' => 'Creamy Alfredo pasta with a smooth, buttery sauce.',
        'Tinapa Carbonara' => 'Creamy carbonara with smoky tinapa flavor.',
        'Egg Pie' => 'Custardy egg pie slice with a tender baked crust.',
        'Puto Bumbong Latte' => 'Holiday latte inspired by puto bumbong flavors.',
        'Buko Pandan Latte' => 'Creamy latte with buko pandan sweetness.',
        'Bibingka Cheesecake' => 'Cheesecake inspired by warm bibingka holiday flavors.',
        'Ube Halaya Cheesecake' => 'Creamy cheesecake with rich ube halaya flavor.'
    ];
    $exactStmt = $pdo->prepare("UPDATE menu_items SET description = ? WHERE name = ? AND (description IS NULL OR description = '')");
    foreach ($productDescriptions as $name => $description) {
        $exactStmt->execute([$description, $name]);
    }

    $defaultMenuItems = [
        [1,'Iced Spanish Latte',145,'Smooth iced espresso with creamy milk and a sweet Spanish-style finish.','IMAGES/001 - Iced Spanish Latte - from #U20b1 145.jpg',1],
        [1,'Iced Almond Mocha',145,'Chocolate espresso over ice with almond notes and milk.','IMAGES/002 - Iced Almond Mocha - from #U20b1 145.jpg',1],
        [1,'Iced Strawberry Latte',135,'Iced milk latte layered with bright strawberry sweetness.','IMAGES/003 - Iced Strawberry Latte - from #U20b1 135.jpg',1],
        [1,'Iced Tiramisu Cream Cafe',145,'Iced coffee topped with tiramisu-inspired cream.','IMAGES/005 - Iced Tiramisu Cream Cafe - from #U20b1 145.jpg',1],
        [1,'Iced Vanilla Latte',145,'Chilled espresso and milk with a soft vanilla finish.','IMAGES/008 - Iced Vanilla Latte - from #U20b1 145.jpg',1],
        [1,'Iced Hazelnut Macchiato',145,'Layered iced macchiato with nutty hazelnut syrup.','IMAGES/009 - Iced Hazelnut Macchiato - from #U20b1 145.jpg',1],
        [1,'Iced Dirty Matcha',145,'Earthy matcha milk poured with a bold espresso shot.','IMAGES/010 - Iced Dirty Matcha - from #U20b1 145.jpg',1],
        [1,'Iced Chocolate',150,'Cold chocolate drink with a creamy, cocoa-rich body.','IMAGES/022 - Iced Chocolate - from #U20b1 150.jpg',1],
        [1,'Iced Yogurt Capsule',150,'Refreshing iced yogurt drink with a tangy finish.','IMAGES/023 - Iced Yogurt Capsule - from #U20b1 150.jpg',1],
        [1,'Iced Strawberry Choco',150,'Strawberry and chocolate blended into a chilled dessert drink.','IMAGES/024 - Iced Strawberry Choco - from #U20b1 150.jpg',1],
        [2,'Hot Strawberry Latte',130,'Warm milk latte with sweet strawberry flavor.','IMAGES/044 - Hot Strawberry Latte - from #U20b1 130.jpg',1],
        [2,'Hot Fresh Steamed Milk',130,'Comforting steamed milk served warm and silky.','IMAGES/045 - Hot Fresh Steamed Milk - from #U20b1 130.jpg',1],
        [2,'Hot Caramel Macchiato',130,'Warm espresso drink with milk and caramel sweetness.','IMAGES/048 - Hot Caramel Macchiato - from #U20b1 130.jpg',1],
        [2,'Hot Chocolate',130,'Classic hot cocoa with a rich, creamy taste.','IMAGES/049 - Hot Chocolate - from #U20b1 130.jpg',1],
        [2,'Hot Tiramisu Cream Cafe',130,'Warm coffee with tiramisu-style cream notes.','IMAGES/050 - Hot Tiramisu Cream Cafe - from #U20b1 130.jpg',1],
        [3,'Choco Java Chip Frappe',195,'Blended coffee frappe with chocolate and java chips.','IMAGES/025 - Choco Java Chip Frappe - from #U20b1 195.jpg',1],
        [3,'Oreo Frappe',195,'Creamy blended frappe with crushed Oreo cookies.','IMAGES/026 - Oreo Frappe - from #U20b1 195.jpg',1],
        [3,'Yogurt Capsule Frappe',180,'Tangy yogurt frappe blended smooth and cold.','IMAGES/027 - Yogurt Capsule Frappe - from #U20b1 180.jpg',1],
        [3,'Dirty Matcha Frappe',150,'Blended matcha frappe finished with espresso depth.','IMAGES/034 - Dirty Matcha Frappe - from #U20b1 150.jpg',1],
        [4,'Sour Green Apple Lemonade Fruit Tea',175,'Fruit tea with tart green apple and lemonade brightness.','IMAGES/052 - Sour Green Apple Lemonade Fruit Tea - from #U20b1 175.jpg',1],
        [4,'Apple Lemonade Fruit Tea',175,'Crisp apple fruit tea balanced with lemonade.','IMAGES/053 - Apple Lemonade Fruit Tea - from #U20b1 175.jpg',1],
        [5,'Hungarian Sausage Meal',240,'Smoky Hungarian sausage meal with a filling plate setup.','IMAGES/004 - Hungarian Sausage Meal - #U20b1 240.jpg',0],
        [5,'Beef Tapa Meal',215,'Savory beef tapa meal served as a hearty rice plate.','IMAGES/015 - Beef Tapa Meal - #U20b1 215.jpg',0],
        [5,'Chicken Adobo Meal',215,'Classic chicken adobo meal with comforting savory sauce.','IMAGES/016 - Chicken Adobo Meal - #U20b1 215.jpg',0],
        [5,'Sausage & Ham Meal',230,'Breakfast-style plate with sausage, ham, and sides.','IMAGES/018 - Sausage & Ham Meal - #U20b1 230.jpg',0],
        [6,'Vegan Pesto',200,'Pasta tossed in herb pesto for a fresh, meat-free option.','IMAGES/068 - Vegan Pesto - #U20b1 200.jpg',0],
        [6,'Mushroom Spaghetti',200,'Spaghetti with mushrooms in a savory, comforting sauce.','IMAGES/069 - Mushroom Spaghetti - #U20b1 200.jpg',0],
        [6,'Creamy Carbonara',210,'Rich carbonara pasta with a creamy, savory sauce.','IMAGES/070 - Creamy Carbonara - #U20b1 210.jpg',0],
        [6,'Alfredo Pasta',210,'Creamy Alfredo pasta with a smooth, buttery sauce.','IMAGES/071 - Alfredo Pasta - #U20b1 210.jpg',0],
        [7,'Brownies',70,'Chocolatey pastry square with a soft, fudgy center.','IMAGES/057 - Brownies - #U20b1 70.jpg',0],
        [7,'Sausage Bun',130,'Savory sausage tucked into a soft baked bun.','IMAGES/058 - Sausage Bun - #U20b1 130.jpg',0],
        [7,'Egg Pie',210,'Custardy egg pie slice with a tender baked crust.','IMAGES/060 - Egg Pie - #U20b1 210.jpg',0],
        [7,'Blueberry Cheesecake',155,'Creamy cheesecake topped with blueberry compote.','IMAGES/063 - Blueberry Cheesecake - #U20b1 155.jpg',0],
        [7,'Carrot Cake',195,'Moist spiced carrot cake with a smooth cream finish.','IMAGES/064 - Carrot Cake - #U20b1 195.jpg',0],
        [7,'Tinapa Carbonara',200,'Creamy carbonara with smoky tinapa flavor.','IMAGES/067 - Tinapa Carbonara - #U20b1 200.jpg',0],
        [8,'Puto Bumbong Latte',145,'Holiday latte inspired by puto bumbong flavors.','IMAGES/puto bumbong latte.jpg',1],
        [8,'Buko Pandan Latte',145,'Creamy latte with buko pandan sweetness.','IMAGES/buko pandan latte.jpg',1],
        [8,'Bibingka Cheesecake',175,'Cheesecake inspired by warm bibingka holiday flavors.','IMAGES/bibingka cheesecake.jpg',0],
        [8,'Ube Halaya Cheesecake',185,'Creamy cheesecake with rich ube halaya flavor.','IMAGES/ube halaya cheesecake.jpg',0],
    ];
    $findMenu = $pdo->prepare("SELECT id FROM menu_items WHERE name = ? LIMIT 1");
    $insertMenu = $pdo->prepare("INSERT INTO menu_items (category_id,name,description,base_price,image_url,is_beverage) VALUES (?,?,?,?,?,?)");
    $updateMenu = $pdo->prepare("UPDATE menu_items SET category_id=?, description=COALESCE(NULLIF(description,''),?), image_url=COALESCE(NULLIF(image_url,''),?), is_beverage=? WHERE id=?");
    foreach ($defaultMenuItems as [$catId,$name,$price,$desc,$image,$isBev]) {
        $findMenu->execute([$name]);
        $existing = $findMenu->fetch();
        if ($existing) {
            $updateMenu->execute([$catId,$desc,$image,$isBev,$existing['id']]);
        } else {
            $insertMenu->execute([$catId,$name,$desc,$price,$image,$isBev]);
        }
    }
    $pdo->exec("UPDATE menu_items SET image_url = REPLACE(image_url, '₱', '#U20b1') WHERE image_url LIKE '%₱%'");
    $pdo->exec("UPDATE menu_items SET image_url = REPLACE(image_url, '/backend/backend/uploads/', '/backend/uploads/') WHERE image_url LIKE '%/backend/backend/uploads/%'");

    echo "Migration completed successfully!";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage();
}
?>
