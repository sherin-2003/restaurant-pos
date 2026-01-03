<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "My Orders";
include '../includes/header.php';

$user_id = $_SESSION['user_id'];

// Fetch orders for this staff
$stmt = $pdo->prepare("
    SELECT o.* 
    FROM orders o
    WHERE o.served_by = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h1 class="mb-4">My Orders</h1>
    
    <div class="card">
        <div class="card-header bg-primary text-white d-flex justify-content-between">
            <h5 class="mb-0">All Orders Handled by Me</h5>
            <a href="take_order.php" class="btn btn-light btn-sm">+ New Order</a>
        </div>
        <div class="card-body">
            <?php if (empty($orders)): ?>
                <div class="alert alert-info">You haven't taken any orders yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Table</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): 
                                // Get order items
                                $stmt = $pdo->prepare("
                                    SELECT m.name, oi.quantity
                                    FROM order_items oi 
                                    JOIN menu m ON oi.menu_id = m.id 
                                    WHERE oi.order_id = ?
                                ");
                                $stmt->execute([$order['id']]);
                                $items = $stmt->fetchAll();
                            ?>
                            <tr>
                                <td><?php echo $order['id']; ?></td>
                                <td><?php echo $order['table_number']; ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                <td>
                                    <?php 
                                    $itemNames = [];
                                    foreach ($items as $item) {
                                        $itemNames[] = $item['quantity'] . 'x ' . $item['name'];
                                    }
                                    echo implode('<br>', $itemNames);
                                    ?>
                                </td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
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
                                <td><?php echo date('M d, h:i A', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="../order/track_order.php#order-<?php echo $order['id']; ?>" class="btn btn-info">Track</a>
                                        <?php if ($order['status'] == 'served'): ?>
                                            <a href="../billing/generate_bill.php?order_id=<?php echo $order['id']; ?>" class="btn btn-success">Bill</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>