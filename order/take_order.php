<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$pageTitle = "Take Order";
include '../includes/header.php';

// Fetch available menu items
$stmt = $pdo->query("SELECT * FROM menu WHERE is_available = 1 ORDER BY category, name");
$menuItems = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_order'])) {
    $table_number = $_POST['table_number'];
    $customer_name = $_POST['customer_name'] ?: 'Walk-in Customer';
    
    // Create order
    $stmt = $pdo->prepare("INSERT INTO orders (table_number, customer_name, served_by) VALUES (?, ?, ?)");
    $stmt->execute([$table_number, $customer_name, $_SESSION['user_id']]);
    $order_id = $pdo->lastInsertId();
    
    // Add order items
    $total_amount = 0;
    foreach ($_POST['items'] as $item) {
        if (!empty($item['menu_id']) && !empty($item['quantity'])) {
            // Get item price
            $stmt = $pdo->prepare("SELECT price FROM menu WHERE id = ?");
            $stmt->execute([$item['menu_id']]);
            $menuItem = $stmt->fetch();
            $price = $menuItem['price'];
            
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['menu_id'], $item['quantity'], $price]);
            $total_amount += $price * $item['quantity'];
        }
    }
    
    // Update order total
    $stmt = $pdo->prepare("UPDATE orders SET total_amount = ? WHERE id = ?");
    $stmt->execute([$total_amount, $order_id]);
    
    $success = "Order #$order_id created successfully! Total: $" . number_format($total_amount, 2);
}
?>

<div class="container mt-4">
    <h1 class="mb-4">Take New Order</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" id="orderForm">
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="mb-3">
                    <label for="table_number" class="form-label">Table Number</label>
                    <input type="number" class="form-control" id="table_number" name="table_number" min="1" max="50" required>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="customer_name" class="form-label">Customer Name (Optional)</label>
                    <input type="text" class="form-control" id="customer_name" name="customer_name" placeholder="Walk-in Customer">
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Order Items</h5>
            </div>
            <div class="card-body">
                <div id="itemsContainer">
                    <div class="row item-row mb-3">
                        <div class="col-md-5">
                            <select class="form-select" name="items[0][menu_id]" required>
                                <option value="">Select Item</option>
                                <?php foreach ($menuItems as $item): ?>
                                    <option value="<?php echo $item['id']; ?>">
                                        <?php echo htmlspecialchars($item['name']); ?> - $<?php echo number_format($item['price'], 2); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="items[0][quantity]" min="1" max="20" placeholder="Qty" required>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger remove-item" style="display: none;">Remove</button>
                        </div>
                    </div>
                </div>
                <button type="button" id="addItem" class="btn btn-success btn-sm">+ Add Item</button>
            </div>
        </div>
        
        <div class="d-flex justify-content-between">
            <a href="../staff/dashboard.php" class="btn btn-secondary">Back</a>
            <button type="submit" name="create_order" class="btn btn-primary">Create Order</button>
        </div>
    </form>
</div>

<script>
let itemIndex = 1;

document.getElementById('addItem').addEventListener('click', function() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'row item-row mb-3';
    newRow.innerHTML = `
        <div class="col-md-5">
            <select class="form-select" name="items[${itemIndex}][menu_id]" required>
                <option value="">Select Item</option>
                <?php foreach ($menuItems as $item): ?>
                    <option value="<?php echo $item['id']; ?>">
                        <?php echo htmlspecialchars($item['name']); ?> - $<?php echo number_format($item['price'], 2); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="number" class="form-control" name="items[${itemIndex}][quantity]" min="1" max="20" placeholder="Qty" required>
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-danger remove-item">Remove</button>
        </div>
    `;
    container.appendChild(newRow);
    itemIndex++;
    
    // Show remove buttons on all rows except first
    document.querySelectorAll('.remove-item').forEach(btn => {
        btn.style.display = 'inline-block';
    });
});

// Event delegation for remove buttons
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-item')) {
        if (document.querySelectorAll('.item-row').length > 1) {
            e.target.closest('.item-row').remove();
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>