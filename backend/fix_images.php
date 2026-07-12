<?php
// Renames image files to remove problematic # characters
// and updates the database with correct image URLs
// DELETE THIS FILE AFTER USE

require_once __DIR__ . '/config.php';

$imageDir = dirname(__DIR__) . '/IMAGES/';
$renamed = 0;
$errors = [];

// Rename files: replace #U20b1 with P (for peso)
if (is_dir($imageDir)) {
    $files = scandir($imageDir);
    foreach ($files as $file) {
        if (strpos($file, '#U20b1') !== false) {
            $newName = str_replace('#U20b1', 'P', $file);
            $oldPath = $imageDir . $file;
            $newPath = $imageDir . $newName;
            if (rename($oldPath, $newPath)) {
                $renamed++;
            } else {
                $errors[] = "Failed to rename: $file";
            }
        }
    }
}

echo "<h3>Renamed $renamed files</h3>";
if (!empty($errors)) {
    echo "<p style='color:red'>Errors: " . implode('<br>', $errors) . "</p>";
}

// Now update the database with correct image paths
$pdo = db();

// Clear and re-insert menu items with correct filenames
$pdo->exec("DELETE FROM menu_items");

$items = [
    // Iced Coffee (category 1)
    [1, 'Iced Spanish Latte', 145, 'IMAGES/001 - Iced Spanish Latte - from P 145.jpg', 1, 'Smooth iced espresso with creamy milk and a sweet Spanish-style finish.'],
    [1, 'Iced Almond Mocha', 145, 'IMAGES/002 - Iced Almond Mocha - from P 145.jpg', 1, 'Chocolate espresso over ice with almond notes and milk.'],
    [1, 'Iced Strawberry Latte', 135, 'IMAGES/003 - Iced Strawberry Latte - from P 135.jpg', 1, 'Iced milk latte layered with bright strawberry sweetness.'],
    [1, 'Iced Tiramisu Cream Cafe', 145, 'IMAGES/005 - Iced Tiramisu Cream Cafe - from P 145.jpg', 1, 'Iced coffee topped with tiramisu-inspired cream.'],
    [1, 'Iced Vanilla Latte', 145, 'IMAGES/008 - Iced Vanilla Latte - from P 145.jpg', 1, 'Chilled espresso and milk with a soft vanilla finish.'],
    [1, 'Iced Hazelnut Macchiato', 145, 'IMAGES/009 - Iced Hazelnut Macchiato - from P 145.jpg', 1, 'Layered iced macchiato with nutty hazelnut syrup.'],
    [1, 'Iced Dirty Matcha', 145, 'IMAGES/010 - Iced Dirty Matcha - from P 145.jpg', 1, 'Earthy matcha milk poured with a bold espresso shot.'],
    [1, 'Iced Chocolate', 150, 'IMAGES/022 - Iced Chocolate - from P 150.jpg', 1, 'Rich chocolate blended with cold milk over ice.'],
    [1, 'Iced Yogurt Capsule', 150, 'IMAGES/023 - Iced Yogurt Capsule - from P 150.jpg', 1, 'Tangy yogurt drink served cold and refreshing.'],
    [1, 'Iced Strawberry Choco', 150, 'IMAGES/024 - Iced Strawberry Choco - from P 150.jpg', 1, 'Strawberry and chocolate blend served over ice.'],

    // Hot Coffee (category 2)
    [2, 'Hot Strawberry Latte', 130, 'IMAGES/044 - Hot Strawberry Latte - from P 130.jpg', 1, 'Warm milk latte with sweet strawberry flavor.'],
    [2, 'Hot Fresh Steamed Milk', 130, 'IMAGES/045 - Hot Fresh Steamed Milk - from P 130.jpg', 1, 'Comforting steamed milk served warm and silky.'],
    [2, 'Hot Caramel Macchiato', 130, 'IMAGES/048 - Hot Caramel Macchiato - from P 130.jpg', 1, 'Warm espresso drink with milk and caramel sweetness.'],
    [2, 'Hot Chocolate', 130, 'IMAGES/049 - Hot Chocolate - from P 130.jpg', 1, 'Classic hot cocoa with a rich, creamy taste.'],
    [2, 'Hot Tiramisu Cream Cafe', 130, 'IMAGES/050 - Hot Tiramisu Cream Cafe - from P 130.jpg', 1, 'Warm coffee with tiramisu-style cream notes.'],

    // Frappe Beverages (category 3)
    [3, 'Choco Java Chip Frappe', 195, 'IMAGES/025 - Choco Java Chip Frappe - from P 195.jpg', 1, 'Blended coffee frappe with chocolate and java chips.'],
    [3, 'Oreo Frappe', 195, 'IMAGES/026 - Oreo Frappe - from P 195.jpg', 1, 'Creamy blended frappe with crushed Oreo cookies.'],
    [3, 'Yogurt Capsule Frappe', 180, 'IMAGES/027 - Yogurt Capsule Frappe - from P 180.jpg', 1, 'Tangy yogurt frappe blended smooth and cold.'],
    [3, 'Dirty Matcha Frappe', 150, 'IMAGES/034 - Dirty Matcha Frappe - from P 150.jpg', 1, 'Blended matcha frappe finished with espresso depth.'],

    // Fruit Teas (category 4)
    [4, 'Sour Green Apple Lemonade Fruit Tea', 175, 'IMAGES/052 - Sour Green Apple Lemonade Fruit Tea - from P 175.jpg', 1, 'Tart green apple tea balanced with lemonade zing.'],
    [4, 'Apple Lemonade Fruit Tea', 175, 'IMAGES/053 - Apple Lemonade Fruit Tea - from P 175.jpg', 1, 'Crisp apple fruit tea balanced with lemonade.'],

    // Meals (category 5)
    [5, 'Hungarian Sausage Meal', 240, 'IMAGES/004 - Hungarian Sausage Meal - P 240.jpg', 0, 'Smoky Hungarian sausage served with rice, eggs, and condiments.'],
    [5, 'Beef Tapa Meal', 215, 'IMAGES/015 - Beef Tapa Meal - P 215.jpg', 0, 'Savory beef tapa meal served as a hearty rice plate.'],
    [5, 'Chicken Adobo Meal', 215, 'IMAGES/016 - Chicken Adobo Meal - P 215.jpg', 0, 'Classic chicken adobo meal with comforting savory sauce.'],
    [5, 'Sausage & Ham Meal', 230, 'IMAGES/018 - Sausage & Ham Meal - P 230.jpg', 0, 'Artisanal sausage and cured ham with rice and eggs.'],
    [5, 'English Breakfast', 230, 'IMAGES/019 - English Breakfast - P 230.jpg', 0, 'Full English breakfast with eggs, sausage, and toast.'],
    [5, 'Garlic Mushroom Beef', 235, 'IMAGES/020 - Garlic Mushroom Beef - P 235.jpg', 0, 'Slow-sauteed beef in garlic mushroom sauce with rice and eggs.'],

    // Pasta (category 6)
    [6, 'Tinapa Carbonara', 200, 'IMAGES/067 - Tinapa Carbonara - P 200.jpg', 0, 'Smoky tinapa flakes in creamy carbonara sauce.'],
    [6, 'Vegan Pesto', 200, 'IMAGES/068 - Vegan Pesto - P 200.jpg', 0, 'Fresh basil pesto pasta made entirely plant-based.'],
    [6, 'Mushroom Spaghetti', 200, 'IMAGES/069 - Mushroom Spaghetti - P 200.jpg', 0, 'Spaghetti tossed with savory mushroom sauce.'],
    [6, 'Creamy Carbonara', 210, 'IMAGES/070 - Creamy Carbonara - P 210.jpg', 0, 'Classic carbonara with rich creamy egg sauce.'],
    [6, 'Alfredo Pasta', 210, 'IMAGES/071 - Alfredo Pasta - P 210.jpg', 0, 'Fettuccine in a smooth, buttery Alfredo sauce.'],

    // Pastries (category 7)
    [7, 'Brownies', 70, 'IMAGES/057 - Brownies - P 70.jpg', 0, 'Chocolatey pastry square with a soft, fudgy center.'],
    [7, 'Sausage Bun', 130, 'IMAGES/058 - Sausage Bun - P 130.jpg', 0, 'Savory sausage tucked into a soft baked bun.'],
    [7, 'Egg Pie', 210, 'IMAGES/060 - Egg Pie - P 210.jpg', 0, 'Classic Filipino egg custard pie, creamy and sweet.'],
    [7, 'Blueberry Cheesecake', 155, 'IMAGES/063 - Blueberry Cheesecake - P 155.jpg', 0, 'Creamy cheesecake topped with blueberry compote.'],
    [7, 'Carrot Cake', 195, 'IMAGES/064 - Carrot Cake - P 195.jpg', 0, 'Moist spiced carrot cake with a smooth cream finish.'],

    // Holiday Flavors (category 8)
    [8, 'Puto Bumbong Latte', 160, 'IMAGES/puto bumbong latte.jpg', 1, 'A festive latte inspired by the classic Filipino holiday treat.'],
    [8, 'Buko Pandan Latte', 160, 'IMAGES/buko pandan latte.jpg', 1, 'Creamy coconut and pandan flavors in a holiday latte.'],
    [8, 'Bibingka Cheesecake', 175, 'IMAGES/bibingka cheesecake.jpg', 0, 'A fusion of Filipino rice cake warmth with New York-style cheesecake.'],
    [8, 'Ube Halaya Cheesecake', 175, 'IMAGES/ube halaya cheesecake.jpg', 0, 'Purple yam jam blended with creamy cheesecake.'],
];

$stmt = $pdo->prepare("INSERT INTO menu_items (category_id, name, base_price, image_url, is_beverage, is_available, description, sort_order) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");

$count = 0;
$sortOrder = 1;
foreach ($items as $item) {
    $stmt->execute([$item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $sortOrder]);
    $count++;
    $sortOrder++;
}

echo "<h3 style='color:green'>✓ Updated $count menu items with correct image paths.</h3>";
echo "<p>Image files renamed: replaced '#U20b1' with 'P' in filenames.</p>";
echo "<br><a href='../menu.html'>→ View Menu</a> | <a href='../admin.html'>→ Admin Panel</a>";
echo "<br><br><b style='color:red'>⚠️ DELETE this file (backend/fix_images.php) now!</b>";
