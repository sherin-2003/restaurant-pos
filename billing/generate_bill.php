<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "Generate Bill";
include '../includes/header.php';

// Fetch orders that are served but not billed
$stmt = $pdo->query("
    SELECT o.* 
    FROM orders o 
    LEFT JOIN bills b ON o.id = b.order_id 
    WHERE o.status = 'served' AND b.id IS NULL 
    ORDER BY o.created_at DESC
");
$pendingBills = $stmt->fetchAll();

// Generate bill
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_bill'])) {
    $order_id = $_POST['order_id'];
    $discount = $_POST['discount'] ?: 0;
    
    // Get order total
    $stmt = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    $bill_amount = $order['total_amount'];
    $tax = $bill_amount * 0.1; // 10% tax
    $final_amount = $bill_amount + $tax - $discount;
    
    $stmt = $pdo->prepare("
        INSERT INTO bills (order_id, bill_amount, tax, discount, final_amount, payment_status)
        VALUES (?, ?, ?, ?, ?, 'unpaid')
    ");
    $stmt->execute([$order_id, $bill_amount, $tax, $discount, $final_amount]);
    
    $bill_id = $pdo->lastInsertId();
    $success = "Bill #$bill_id generated successfully! Amount: $" . number_format($final_amount, 2);
}
?>

<div class="container mt-4">
    <h1 class="mb-4">Generate Bill</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Pending Bills</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($pendingBills)): ?>
                        <div class="alert alert-info">No pending bills. All served orders are billed.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Order #</th>
                                        <th>Table</th>
                                        <th>Customer</th>
                                        <th>Total</th>
                                        <th>Time</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingBills as $order): ?>
                                    <tr>
                                        <td><?php echo $order['id']; ?></td>
                                        <td><?php echo $order['table_number']; ?></td>
                                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><?php echo date('h:i A', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#billModal<?php echo $order['id']; ?>">
                                                Generate Bill
                                            </button>
                                            
                                            <!-- Bill Modal -->
                                            <div class="modal fade" id="billModal<?php echo $order['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="POST">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Generate Bill for Order #<?php echo $order['id']; ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="mb-3">
                                                                    <label>Order Amount</label>
                                                                    <input type="text" class="form-control" value="$<?php echo number_format($order['total_amount'], 2); ?>" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label>Tax (10%)</label>
                                                                    <input type="text" class="form-control" value="$<?php echo number_format($order['total_amount'] * 0.1, 2); ?>" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label>Discount ($)</label>
                                                                    <input type="number" step="0.01" class="form-control" name="discount" value="0" min="0" max="<?php echo $order['total_amount']; ?>">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label>Final Amount</label>
                                                                    <input type="text" class="form-control" value="$<?php echo number_format($order['total_amount'] * 1.1, 2); ?>" readonly>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="generate_bill" class="btn btn-primary">Generate Bill</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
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
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Quick Stats</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Today's revenue
                    $stmt = $pdo->query("SELECT SUM(final_amount) as total FROM bills WHERE DATE(created_at) = CURDATE()");
                    $todayRevenue = $stmt->fetch()['total'] ?: 0;
                    
                    // Pending payments
                    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM bills WHERE payment_status = 'unpaid'");
                    $pendingPayments = $stmt->fetch()['pending'];
                    ?>
                    
                    <div class="mb-3">
                        <h6>Today's Revenue</h6>
                        <h4 class="text-success">$<?php echo number_format($todayRevenue, 2); ?></h4>
                    </div>
                    <div class="mb-3">
                        <h6>Pending Payments</h6>
                        <h4 class="text-warning"><?php echo $pendingPayments; ?></h4>
                    </div>
                    <div>
                        <a href="view_bills.php" class="btn btn-info w-100">View All Bills</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>