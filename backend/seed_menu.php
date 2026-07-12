<?php
// Seeds all menu items with images
// DELETE THIS FILE AFTER USE

require_once __DIR__ . '/config.php';

$pdo = db();

// Ensure categories exist
$pdo->exec("INSERT IGNORE INTO menu_categories (id, name, sort_order) VALUES
    (1,'Iced Coffee',1),(2,'Hot Coffee',2),(3,'Frappe Beverages',3),(4,'Fruit Teas',4),
    (5,'Meals',5),(6,'Pasta',6),(7,'Pastries',7),(8,'Holiday Flavors',8)");

// Clear existing menu items to avoid duplicates
$pdo->exec("DELETE FROM menu_items");

// Menu items: [category_id, name, price, image_filename, is_beverage, description]
$items = [
    // Iced Coffee (category 1)
    [1, 'Iced Spanish Latte', 145, '001 - Iced Spanish Latte - from #U20b1 145.jpg', 1, 'Smooth iced espresso with creamy milk and a sweet Spanish-style finish.'],
    [1, 'Iced Almond Mocha', 145, '002 - Iced Almond Mocha - from #U20b1 145.jpg', 1, 'Chocolate espresso over ice with almond notes and milk.'],
    [1, 'Iced Strawberry Latte', 135, '003 - Iced Strawberry Latte - from #U20b1 135.jpg', 1, 'Iced milk latte layered with bright strawberry sweetness.'],
    [1, 'Iced Tiramisu Cream Cafe', 145, '005 - Iced Tiramisu Cream Cafe - from #U20b1 145.jpg', 1, 'Iced coffee topped with tiramisu-inspired cream.'],
    [1, 'Iced Vanilla Latte', 145, '008 - Iced Vanilla Latte - from #U20b1 145.jpg', 1, 'Chilled espresso and milk with a soft vanilla finish.'],
    [1, 'Iced Hazelnut Macchiato', 145, '009 - Iced Hazelnut Macchiato - from #U20b1 145.jpg', 1, 'Layered iced macchiato with nutty hazelnut syrup.'],
    [1, 'Iced Dirty Matcha', 145, '010 - Iced Dirty Matcha - from #U20b1 145.jpg', 1, 'Earthy matcha milk poured with a bold espresso shot.'],
    [1, 'Iced Chocolate', 150, '022 - Iced Chocolate - from #U20b1 150.jpg', 1, 'Rich chocolate blended with cold milk over ice.'],
    [1, 'Iced Yogurt Capsule', 150, '023 - Iced Yogurt Capsule - from #U20b1 150.jpg', 1, 'Tangy yogurt drink served cold and refreshing.'],
    [1, 'Iced Strawberry Choco', 150, '024 - Iced Strawberry Choco - from #U20b1 150.jpg', 1, 'Strawberry and chocolate blend served over ice.'],

    // Hot Coffee (category 2)
    [2, 'Hot Strawberry Latte', 130, '044 - Hot Strawberry Latte - from #U20b1 130.jpg', 1, 'Warm milk latte with sweet strawberry flavor.'],
    [2, 'Hot Fresh Steamed Milk', 130, '045 - Hot Fresh Steamed Milk - from #U20b1 130.jpg', 1, 'Comforting steamed milk served warm and silky.'],
    [2, 'Hot Caramel Macchiato', 130, '048 - Hot Caramel Macchiato - from #U20b1 130.jpg', 1, 'Warm espresso drink with milk and caramel sweetness.'],
    [2, 'Hot Chocolate', 130, '049 - Hot Chocolate - from #U20b1 130.jpg', 1, 'Classic hot cocoa with a rich, creamy taste.'],
    [2, 'Hot Tiramisu Cream Cafe', 130, '050 - Hot Tiramisu Cream Cafe - from #U20b1 130.jpg', 1, 'Warm coffee with tiramisu-style cream notes.'],

    // Frappe Beverages (category 3)
    [3, 'Choco Java Chip Frappe', 195, '025 - Choco Java Chip Frappe - from #U20b1 195.jpg', 1, 'Blended coffee frappe with chocolate and java chips.'],
    [3, 'Oreo Frappe', 195, '026 - Oreo Frappe - from #U20b1 195.jpg', 1, 'Creamy blended frappe with crushed Oreo cookies.'],
    [3, 'Yogurt Capsule Frappe', 180, '027 - Yogurt Capsule Frappe - from #U20b1 180.jpg', 1, 'Tangy yogurt frappe blended smooth and cold.'],
    [3, 'Dirty Matcha Frappe', 150, '034 - Dirty Matcha Frappe - from #U20b1 150.jpg', 1, 'Blended matcha frappe finished with espresso depth.'],

    // Fruit Teas (category 4)
    [4, 'Sour Green Apple Lemonade Fruit Tea', 175, '052 - Sour Green Apple Lemonade Fruit Tea - from #U20b1 175.jpg', 1, 'Tart green apple tea balanced with lemonade zing.'],
    [4, 'Apple Lemonade Fruit Tea', 175, '053 - Apple Lemonade Fruit Tea - from #U20b1 175.jpg', 1, 'Crisp apple fruit tea balanced with lemonade.'],

    // Meals (category 5)
    [5, 'Hungarian Sausage Meal', 240, '004 - Hungarian Sausage Meal - #U20b1 240.jpg', 0, 'Smoky Hungarian sausage served with rice, eggs, and condiments.'],
    [5, 'Beef Tapa Meal', 215, '015 - Beef Tapa Meal - #U20b1 215.jpg', 0, 'Savory beef tapa meal served as a hearty rice plate.'],
    [5, 'Chicken Adobo Meal', 215, '016 - Chicken Adobo Meal - #U20b1 215.jpg', 0, 'Classic chicken adobo meal with comforting savory sauce.'],
    [5, 'Sausage & Ham Meal', 230, '018 - Sausage & Ham Meal - #U20b1 230.jpg', 0, 'Artisanal sausage and cured ham with rice and eggs.'],
    [5, 'English Breakfast', 230, '019 - English Breakfast - #U20b1 230.jpg', 0, 'Full English breakfast with eggs, sausage, and toast.'],
    [5, 'Garlic Mushroom Beef', 235, '020 - Garlic Mushroom Beef - #U20b1 235.jpg', 0, 'Slow-sauteed beef in garlic mushroom sauce with rice and eggs.'],

    // Pasta (category 6)
    [6, 'Tinapa Carbonara', 200, '067 - Tinapa Carbonara - #U20b1 200.jpg', 0, 'Smoky tinapa flakes in creamy carbonara sauce.'],
    [6, 'Vegan Pesto', 200, '068 - Vegan Pesto - #U20b1 200.jpg', 0, 'Fresh basil pesto pasta made entirely plant-based.'],
    [6, 'Mushroom Spaghetti', 200, '069 - Mushroom Spaghetti - #U20b1 200.jpg', 0, 'Spaghetti tossed with savory mushroom sauce.'],
    [6, 'Creamy Carbonara', 210, '070 - Creamy Carbonara - #U20b1 210.jpg', 0, 'Classic carbonara with rich creamy egg sauce.'],
    [6, 'Alfredo Pasta', 210, '071 - Alfredo Pasta - #U20b1 210.jpg', 0, 'Fettuccine in a smooth, buttery Alfredo sauce.'],

    // Pastries (category 7)
    [7, 'Brownies', 70, '057 - Brownies - #U20b1 70.jpg', 0, 'Chocolatey pastry square with a soft, fudgy center.'],
    [7, 'Sausage Bun', 130, '058 - Sausage Bun - #U20b1 130.jpg', 0, 'Savory sausage tucked into a soft baked bun.'],
    [7, 'Egg Pie', 210, '060 - Egg Pie - #U20b1 210.jpg', 0, 'Classic Filipino egg custard pie, creamy and sweet.'],
    [7, 'Blueberry Cheesecake', 155, '063 - Blueberry Cheesecake - #U20b1 155.jpg', 0, 'Creamy cheesecake topped with blueberry compote.'],
    [7, 'Carrot Cake', 195, '064 - Carrot Cake - #U20b1 195.jpg', 0, 'Moist spiced carrot cake with a smooth cream finish.'],

    // Holiday Flavors (category 8)
    [8, 'Puto Bumbong Latte', 160, 'puto bumbong latte.jpg', 1, 'A festive latte inspired by the classic Filipino holiday treat.'],
    [8, 'Buko Pandan Latte', 160, 'buko pandan latte.jpg', 1, 'Creamy coconut and pandan flavors in a holiday latte.'],
    [8, 'Bibingka Cheesecake', 175, 'bibingka cheesecake.jpg', 0, 'A fusion of Filipino rice cake warmth with New York-style cheesecake.'],
    [8, 'Ube Halaya Cheesecake', 175, 'ube halaya cheesecake.jpg', 0, 'Purple yam jam blended with creamy cheesecake.'],
];

$stmt = $pdo->prepare("INSERT INTO menu_items (category_id, name, base_price, image_url, is_beverage, is_available, description, sort_order) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");

$count = 0;
$sortOrder = 1;
foreach ($items as $item) {
    $imageUrl = 'IMAGES/' . $item[3];
    $stmt->execute([$item[0], $item[1], $item[2], $imageUrl, $item[4], $item[5], $sortOrder]);
    $count++;
    $sortOrder++;
}

echo "<h2 style='color:green'>✓ Done! Added $count menu items.</h2>";
echo "<p>Categories: Iced Coffee, Hot Coffee, Frappe Beverages, Fruit Teas, Meals, Pasta, Pastries, Holiday Flavors</p>";
echo "<br><a href='../menu.html'>→ View Menu</a> | <a href='../admin.html'>→ Admin Panel</a>";
echo "<br><br><b style='color:red'>⚠️ DELETE this file (backend/seed_menu.php) now!</b>";
