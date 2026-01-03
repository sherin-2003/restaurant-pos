<?php
require_once 'config/auth.php';
redirectIfNotLoggedIn();

$pageTitle = "Dashboard";
include 'includes/header.php';
?>

<div class="container mt-5">
    <h1 class="mb-4">Restaurant Dashboard</h1>
    
    <div class="row">
        <?php if (isAdmin()): ?>
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Admin Panel</h5>
                    <p class="card-text">Manage staff, menu, and view reports</p>
                    <a href="admin/dashboard.php" class="btn btn-light">Go to Admin</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Take Orders</h5>
                    <p class="card-text">Create new customer orders</p>
                    <a href="staff/take_order.php" class="btn btn-light">Take Order</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Order Tracking</h5>
                    <p class="card-text">View and update order status</p>
                    <a href="order/track_order.php" class="btn btn-light">Track Orders</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Billing</h5>
                    <p class="card-text">Generate and view bills</p>
                    <a href="billing/generate_bill.php" class="btn btn-light">Manage Bills</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>