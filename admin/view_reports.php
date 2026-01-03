<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotAdmin();

$pageTitle = "View Reports";
include '../includes/header.php';

// Get date range
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Sales report
$stmt = $pdo->prepare("
    SELECT 
        DATE(b.created_at) as sale_date,
        COUNT(*) as orders_count,
        SUM(b.final_amount) as total_sales
    FROM bills b
    WHERE b.created_at BETWEEN ? AND ?
    GROUP BY DATE(b.created_at)
    ORDER BY sale_date DESC
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$salesData = $stmt->fetchAll();

// Top items
$stmt = $pdo->prepare("
    SELECT 
        m.name,
        SUM(oi.quantity) as total_sold,
        SUM(oi.quantity * oi.price) as revenue
    FROM order_items oi
    JOIN menu m ON oi.menu_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.created_at BETWEEN ? AND ?
    GROUP BY m.id
    ORDER BY total_sold DESC
    LIMIT 10
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$topItems = $stmt->fetchAll();

// Summary
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT o.id) as total_orders,
        COUNT(DISTINCT b.id) as total_bills,
        SUM(b.final_amount) as total_revenue,
        AVG(b.final_amount) as avg_bill
    FROM orders o
    LEFT JOIN bills b ON o.id = b.order_id
    WHERE o.created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$summary = $stmt->fetch();
?>

<div class="container mt-4">
    <h1 class="mb-4">Sales Reports</h1>
    
    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Filter Reports</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label>Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label>End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2 align-self-end">
                    <a href="view_reports.php" class="btn btn-secondary w-100">Reset</a>
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="button" onclick="window.print()" class="btn btn-info w-100">Print Report</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Orders</h5>
                    <h2><?php echo $summary['total_orders'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Revenue</h5>
                    <h2>$<?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Average Bill</h5>
                    <h2>$<?php echo number_format($summary['avg_bill'] ?? 0, 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Total Bills</h5>
                    <h2><?php echo $summary['total_bills'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sales Data Table -->
    <div class="row">
        <div class="col-md-7">
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Daily Sales Report</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Sales</th>
                                    <th>Average</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($salesData as $sale): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($sale['sale_date'])); ?></td>
                                    <td><?php echo $sale['orders_count']; ?></td>
                                    <td>$<?php echo number_format($sale['total_sales'], 2); ?></td>
                                    <td>$<?php echo number_format($sale['total_sales'] / $sale['orders_count'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-5">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">Top Selling Items</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topItems as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td><?php echo $item['total_sold']; ?></td>
                                    <td>$<?php echo number_format($item['revenue'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>