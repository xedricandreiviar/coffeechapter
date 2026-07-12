<?php
require_once __DIR__ . '/../token.php';

// ✅ CORRECT - has daily_report
$action = $_GET['action'] ?? '';
if ($action === 'monthly')           doMonthlyAnalytics();
elseif ($action === 'sales_report')  doSalesReport();
elseif ($action === 'daily_report')  doDailyReport();
else fail('Unknown action.', 404);

function doMonthlyAnalytics(): void {
    require_superadmin();

    $year = (int)($_GET['year'] ?? date('Y'));
    $month = (int)($_GET['month'] ?? date('m'));

    $pdo = db();

    // Get orders for the specified month
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            SUM(tax_rate * (total_amount - delivery_fee - discount_amount)) as total_tax,
            SUM(discount_amount) as total_discounts,
            SUM(delivery_fee) as total_delivery_fees,
            AVG(total_amount) as average_order_value
        FROM orders
        WHERE YEAR(created_at) = ? AND MONTH(created_at) = ? AND status = 'completed'
    ");
    $stmt->execute([$year, $month]);
    $stats = $stmt->fetch();

    // Get top product
    $topProductStmt = $pdo->prepare("
        SELECT
            oi.item_name,
            SUM(oi.quantity) as total_quantity
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE YEAR(o.created_at) = ? AND MONTH(o.created_at) = ? AND o.status = 'completed'
        GROUP BY oi.item_name
        ORDER BY total_quantity DESC
        LIMIT 1
    ");
    $topProductStmt->execute([$year, $month]);
    $topProduct = $topProductStmt->fetch();

    $analytics = [
        'year' => $year,
        'month' => $month,
        'total_orders' => (int)($stats['total_orders'] ?? 0),
        'total_revenue' => (float)($stats['total_revenue'] ?? 0),
        'total_tax' => (float)($stats['total_tax'] ?? 0),
        'total_discounts' => (float)($stats['total_discounts'] ?? 0),
        'total_delivery_fees' => (float)($stats['total_delivery_fees'] ?? 0),
        'average_order_value' => (float)($stats['average_order_value'] ?? 0),
        'top_product' => $topProduct['item_name'] ?? 'N/A',
        'top_product_orders' => (int)($topProduct['total_quantity'] ?? 0)
    ];

    // Store in monthly_analytics table for caching
    $insertStmt = $pdo->prepare("
        INSERT INTO monthly_analytics
        (year, month, total_orders, total_revenue, total_tax, total_discounts, total_delivery_fees, average_order_value, top_product, top_product_orders)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        total_orders = VALUES(total_orders),
        total_revenue = VALUES(total_revenue),
        total_tax = VALUES(total_tax),
        total_discounts = VALUES(total_discounts),
        total_delivery_fees = VALUES(total_delivery_fees),
        average_order_value = VALUES(average_order_value),
        top_product = VALUES(top_product),
        top_product_orders = VALUES(top_product_orders)
    ");
    $insertStmt->execute([
        $year, $month,
        $analytics['total_orders'],
        $analytics['total_revenue'],
        $analytics['total_tax'],
        $analytics['total_discounts'],
        $analytics['total_delivery_fees'],
        $analytics['average_order_value'],
        $analytics['top_product'],
        $analytics['top_product_orders']
    ]);

    ok($analytics);
}

function doSalesReport(): void {
    require_superadmin();

    $year = (int)($_GET['year'] ?? date('Y'));
    $pdo = db();

    $stmt = $pdo->prepare("
        SELECT
            MONTH(created_at) AS month,
            COUNT(*) AS total_orders,
            SUM(total_amount) AS total_revenue,
            SUM(delivery_fee) AS total_delivery_fees,
            AVG(total_amount) AS average_order_value
        FROM orders
        WHERE YEAR(created_at) = ? AND status = 'completed'
        GROUP BY MONTH(created_at)
        ORDER BY MONTH(created_at)
    ");
    $stmt->execute([$year]);
    $rows = $stmt->fetchAll();

    $months = [];
    for ($m = 1; $m <= 12; $m++) {
        $months[$m] = [
            'month' => $m,
            'label' => date('M', mktime(0, 0, 0, $m, 1)),
            'total_orders' => 0,
            'total_revenue' => 0.0,
            'total_delivery_fees' => 0.0,
            'average_order_value' => 0.0
        ];
    }
    foreach ($rows as $row) {
        $m = (int)$row['month'];
        $months[$m]['total_orders'] = (int)$row['total_orders'];
        $months[$m]['total_revenue'] = (float)$row['total_revenue'];
        $months[$m]['total_delivery_fees'] = (float)$row['total_delivery_fees'];
        $months[$m]['average_order_value'] = (float)$row['average_order_value'];
    }

    ok([
        'year' => $year,
        'months' => array_values($months),
        'year_total_orders' => array_sum(array_column($months, 'total_orders')),
        'year_total_revenue' => array_sum(array_column($months, 'total_revenue'))
    ]);
}

function doDailyReport(): void {
    require_admin(); // regular admin can view, not just superadmin

    $date = $_GET['date'] ?? date('Y-m-d');
    $pdo  = db();

    // Summary stats for the day
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            SUM(delivery_fee) as total_delivery_fees,
            SUM(discount_amount) as total_discounts,
            AVG(total_amount) as average_order_value
        FROM orders
        WHERE DATE(created_at) = ? AND status = 'completed'
    ");
    $stmt->execute([$date]);
    $summary = $stmt->fetch();

    // All orders for the day (all statuses for full report)
    $ordStmt = $pdo->prepare("
        SELECT o.id, o.order_code, o.customer_name, o.delivery_address,
               o.delivery_area, o.total_amount, o.delivery_fee,
               o.discount_amount, o.payment_method, o.status,
               o.created_at, o.notes
        FROM orders o
        WHERE DATE(o.created_at) = ?
        ORDER BY o.created_at ASC
    ");
    $ordStmt->execute([$date]);
    $orders = $ordStmt->fetchAll();

    // Attach items to each order
    $itemStmt = $pdo->prepare("SELECT item_name, quantity, unit_price FROM order_items WHERE order_id = ?");
    foreach ($orders as &$ord) {
        $itemStmt->execute([$ord['id']]);
        $ord['items'] = $itemStmt->fetchAll();
    }

    // Top products for the day
    $topStmt = $pdo->prepare("
        SELECT oi.item_name, SUM(oi.quantity) as total_qty,
               SUM(oi.unit_price * oi.quantity) as total_sales
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE DATE(o.created_at) = ? AND o.status = 'completed'
        GROUP BY oi.item_name
        ORDER BY total_qty DESC
        LIMIT 10
    ");
    $topStmt->execute([$date]);
    $topProducts = $topStmt->fetchAll();

    ok([
        'date'         => $date,
        'summary'      => $summary,
        'orders'       => $orders,
        'top_products' => $topProducts,
    ]);
}


?>
