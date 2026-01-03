<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "Order History";
include '../includes/header.php';

// Date filter
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Fetch order history
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name as staff_name, b.payment_status
    FROM orders o
    LEFT JOIN users u ON o.served_by = u.id
    LEFT JOIN bills b ON o.id = b.order_id
    WHERE o.created_at BETWEEN ? AND ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$start_date . ' 00:00:00', $end_date . ' 23:59:59']);
$orders = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h1 class="mb-4">Order History</h1>
    
    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Filter Orders</h5>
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
                    <a href="order_history.php" class="btn btn-secondary w-100">Reset</a>
                </div>
                <div class="col-md-2 align-self-end text-end">
                    <a href="track_order.php" class="btn btn-info">Live Tracking</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Orders Table -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Order History (<?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Date & Time</th>
                            <th>Customer</th>
                            <th>Table</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Staff</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): 
                            // Get item count
                            $stmt = $pdo->prepare("SELECT COUNT(*) as item_count FROM order_items WHERE order_id = ?");
                            $stmt->execute([$order['id']]);
                            $itemCount = $stmt->fetch()['item_count'];
                        ?>
                        <tr>
                            <td><?php echo $order['id']; ?></td>
                            <td>
                                <?php echo date('M d', strtotime($order['created_at'])); ?><br>
                                <small><?php echo date('h:i A', strtotime($order['created_at'])); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td><?php echo $order['table_number']; ?></td>
                            <td>
                                <?php echo $itemCount; ?> items<br>
                                <a href="#" data-bs-toggle="modal" data-bs-target="#itemsModal<?php echo $order['id']; ?>" class="small">View Details</a>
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
                            <td><?php echo $order['staff_name']; ?></td>
                            <td>
                                <?php if ($order['payment_status']): ?>
                                    <span class="badge <?php echo $order['payment_status'] == 'paid' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No Bill</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- Items Modal -->
                        <div class="modal fade" id="itemsModal<?php echo $order['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Order #<?php echo $order['id']; ?> Details</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php
                                        $stmt = $pdo->prepare("
                                            SELECT m.name, oi.quantity, oi.price
                                            FROM order_items oi
                                            JOIN menu m ON oi.menu_id = m.id
                                            WHERE oi.order_id = ?
                                        ");
                                        $stmt->execute([$order['id']]);
                                        $items = $stmt->fetchAll();
                                        ?>
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Qty</th>
                                                    <th>Price</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($items as $item): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                                                    <td>$<?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (empty($orders)): ?>
                <div class="alert alert-info text-center">No orders found in the selected date range.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>