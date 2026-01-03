<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "View Bills";
include '../includes/header.php';

// Filter by date
$filter_date = $_GET['date'] ?? date('Y-m-d');

// Fetch bills
$stmt = $pdo->prepare("
    SELECT b.*, o.table_number, o.customer_name, u.full_name as staff_name
    FROM bills b
    JOIN orders o ON b.order_id = o.id
    JOIN users u ON o.served_by = u.id
    WHERE DATE(b.created_at) = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$filter_date]);
$bills = $stmt->fetchAll();

// Summary
$stmt = $pdo->prepare("
    SELECT 
        SUM(final_amount) as daily_total,
        COUNT(*) as bill_count,
        SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_count
    FROM bills
    WHERE DATE(created_at) = ?
");
$stmt->execute([$filter_date]);
$summary = $stmt->fetch();
?>

<div class="container mt-4">
    <h1 class="mb-4">View Bills</h1>
    
    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Filter Bills</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label>Select Date</label>
                    <input type="date" class="form-control" name="date" value="<?php echo $filter_date; ?>">
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2 align-self-end">
                    <a href="view_bills.php" class="btn btn-secondary w-100">Today</a>
                </div>
                <div class="col-md-4 align-self-end text-end">
                    <a href="generate_bill.php" class="btn btn-success">+ Generate New Bill</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Bills</h5>
                    <h2><?php echo $summary['bill_count'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Daily Revenue</h5>
                    <h2>$<?php echo number_format($summary['daily_total'] ?? 0, 2); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Paid Bills</h5>
                    <h2><?php echo $summary['paid_count'] ?? 0; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Pending Payments</h5>
                    <h2><?php echo ($summary['bill_count'] ?? 0) - ($summary['paid_count'] ?? 0); ?></h2>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bills Table -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Bills for <?php echo date('F d, Y', strtotime($filter_date)); ?></h5>
        </div>
        <div class="card-body">
            <?php if (empty($bills)): ?>
                <div class="alert alert-info">No bills found for this date.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Bill #</th>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Table</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Staff</th>
                                <th>Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $bill): ?>
                            <tr>
                                <td><?php echo $bill['id']; ?></td>
                                <td><?php echo $bill['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($bill['customer_name']); ?></td>
                                <td><?php echo $bill['table_number']; ?></td>
                                <td>
                                    <strong>$<?php echo number_format($bill['final_amount'], 2); ?></strong><br>
                                    <small class="text-muted">
                                        Bill: $<?php echo number_format($bill['bill_amount'], 2); ?> | 
                                        Tax: $<?php echo number_format($bill['tax'], 2); ?> | 
                                        Disc: $<?php echo number_format($bill['discount'], 2); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge <?php echo $bill['payment_status'] == 'paid' ? 'bg-success' : 'bg-danger'; ?>">
                                        <?php echo ucfirst($bill['payment_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo $bill['staff_name']; ?></td>
                                <td><?php echo date('h:i A', strtotime($bill['created_at'])); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="print_bill.php?id=<?php echo $bill['id']; ?>" class="btn btn-info" target="_blank">Print</a>
                                        <?php if ($bill['payment_status'] == 'unpaid'): ?>
                                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#payModal<?php echo $bill['id']; ?>">
                                                Mark Paid
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Payment Modal -->
                                    <div class="modal fade" id="payModal<?php echo $bill['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" action="update_payment.php">
                                                    <input type="hidden" name="bill_id" value="<?php echo $bill['id']; ?>">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Mark Bill #<?php echo $bill['id']; ?> as Paid</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label>Amount: $<?php echo number_format($bill['final_amount'], 2); ?></label>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label>Payment Method</label>
                                                            <select class="form-select" name="payment_method" required>
                                                                <option value="cash">Cash</option>
                                                                <option value="card">Card</option>
                                                                <option value="upi">UPI</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Mark as Paid</button>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>