<?php
require_once '../config/auth.php';
redirectIfNotAdmin();

$pageTitle = "Admin Dashboard";
include '../includes/header.php';
?>

<div class="container mt-4">
    <h1 class="mb-4">Admin Dashboard</h1>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="manage_staff.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-people-fill"></i> Manage Staff
                        </a>
                        <a href="manage_menu.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-menu-button-wide"></i> Manage Menu
                        </a>
                        <a href="view_reports.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-bar-chart-line"></i> View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Today's Stats</h5>
                </div>
                <div class="card-body">
                    <?php
                    require_once '../config/database.php';
                    
                    // Get today's orders count
                    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()");
                    $todayOrders = $stmt->fetch()['total'];
                    
                    // Get today's revenue
                    $stmt = $pdo->query("SELECT SUM(final_amount) as revenue FROM bills WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'");
                    $todayRevenue = $stmt->fetch()['revenue'] ?: 0;
                    ?>
                    
                    <div class="mb-3">
                        <h6>Today's Orders: <span class="badge bg-primary"><?php echo $todayOrders; ?></span></h6>
                    </div>
                    <div class="mb-3">
                        <h6>Today's Revenue: <span class="badge bg-success">$<?php echo number_format($todayRevenue, 2); ?></span></h6>
                    </div>
                    <div class="mb-0">
                        <h6>Active Staff: <span class="badge bg-info">2</span></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>