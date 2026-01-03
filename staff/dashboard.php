<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "Staff Dashboard";
include '../includes/header.php';

// Get staff stats
$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Today's orders
$stmt = $pdo->prepare("
    SELECT COUNT(*) as today_orders, 
           SUM(total_amount) as today_sales
    FROM orders 
    WHERE served_by = ? 
    AND DATE(created_at) = ?
");
$stmt->execute([$user_id, $today]);
$stats = $stmt->fetch();

// Pending orders
$stmt = $pdo->prepare("
    SELECT COUNT(*) as pending_orders
    FROM orders 
    WHERE served_by = ? 
    AND status IN ('pending', 'preparing', 'ready')
");
$stmt->execute([$user_id]);
$pending = $stmt->fetch()['pending_orders'];
?>

<div class="container mt-4">
    <h1 class="mb-4">Staff Dashboard</h1>
    
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Today's Orders</h5>
                    <h2><?php echo $stats['today_orders'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Today's Sales</h5>
                    <h2>$<?php echo number_format($stats['today_sales'] ?? 0, 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Pending Orders</h5>
                    <h2><?php echo $pending; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Quick Actions</h5>
                    <div class="d-grid gap-2">
                        <a href="take_order.php" class="btn btn-light">New Order</a>
                        <a href="view_orders.php" class="btn btn-light">My Orders</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Orders -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Recent Orders</h5>
        </div>
        <div class="card-body">
            <?php
            $stmt = $pdo->prepare("
                SELECT o.* 
                FROM orders o
                WHERE o.served_by = ?
                ORDER BY o.created_at DESC
                LIMIT 10
            ");
            $stmt->execute([$user_id]);
            $recentOrders = $stmt->fetchAll();
            ?>
            
            <?php if (empty($recentOrders)): ?>
                <div class="alert alert-info">No orders yet. Start by taking a new order!</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Table</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?php echo $order['id']; ?></td>
                                <td><?php echo $order['table_number']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td>
                                    <span class="badge 
                                        <?php 
                                        switch($order['status']) {
                                            case 'pending': echo 'bg-warning'; break;
                                            case 'preparing': echo 'bg-info'; break;
                                            case 'ready': echo 'bg-primary'; break;
                                            case 'served': echo 'bg-success'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td><?php echo date('h:i A', strtotime($order['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <div class="text-center mt-3">
                <a href="view_orders.php" class="btn btn-primary">View All Orders</a>
                <a href="take_order.php" class="btn btn-success">Take New Order</a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>