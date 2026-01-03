<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "Track Orders";
include '../includes/header.php';

// Update order status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    
    if ($status == 'served') {
        // Auto-create bill when order is served
        $stmt = $pdo->prepare("
            INSERT INTO bills (order_id, bill_amount, tax, discount, final_amount)
            SELECT 
                o.id,
                o.total_amount,
                o.total_amount * 0.1, -- 10% tax
                0,
                o.total_amount + (o.total_amount * 0.1)
            FROM orders o
            WHERE o.id = ?
        ");
        $stmt->execute([$order_id]);
    }
}

// Fetch orders
$stmt = $pdo->query("
    SELECT o.*, u.full_name as staff_name 
    FROM orders o 
    LEFT JOIN users u ON o.served_by = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h1 class="mb-4">Order Tracking</h1>
    
    <div class="table-responsive">
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Order #</th>
                    <th>Table</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Staff</th>
                    <th>Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): 
                    // Get order items
                    $stmt = $pdo->prepare("
                        SELECT m.name, oi.quantity, oi.price 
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
                        <?php foreach ($items as $item): ?>
                            <div><?php echo $item['quantity'] . 'x ' . htmlspecialchars($item['name']); ?></div>
                        <?php endforeach; ?>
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
                                default: echo 'bg-secondary';
                            }
                            ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $order['staff_name']; ?></td>
                    <td><?php echo date('h:i A', strtotime($order['created_at'])); ?></td>
                    <td>
                        <?php if ($order['status'] != 'served'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="preparing" <?php echo $order['status'] == 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                <option value="ready" <?php echo $order['status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                <option value="served" <?php echo $order['status'] == 'served' ? 'selected' : ''; ?>>Served</option>
                            </select>
                            <input type="hidden" name="update_status" value="1">
                        </form>
                        <?php else: ?>
                        <a href="../billing/view_bills.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-info">View Bill</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>