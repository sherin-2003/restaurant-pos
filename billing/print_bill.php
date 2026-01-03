<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotLoggedIn();

$bill_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT b.*, o.*, u.full_name as staff_name
    FROM bills b
    JOIN orders o ON b.order_id = o.id
    JOIN users u ON o.served_by = u.id
    WHERE b.id = ?
");
$stmt->execute([$bill_id]);
$bill = $stmt->fetch();

if (!$bill) {
    die("Bill not found!");
}

// Get order items
$stmt = $pdo->prepare("
    SELECT m.name, oi.quantity, oi.price, (oi.quantity * oi.price) as total
    FROM order_items oi
    JOIN menu m ON oi.menu_id = m.id
    WHERE oi.order_id = ?
");
$stmt->execute([$bill['order_id']]);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bill #<?php echo $bill['id']; ?> - Restaurant</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .bill-container { max-width: 400px; margin: 0 auto; border: 2px solid #000; padding: 20px; }
        .header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header p { margin: 5px 0; }
        .bill-info { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .items-table th, .items-table td { border-bottom: 1px solid #ddd; padding: 8px; text-align: left; }
        .items-table th { background-color: #f2f2f2; }
        .total-section { border-top: 2px solid #000; padding-top: 10px; margin-top: 20px; }
        .total-row { display: flex; justify-content: space-between; margin: 5px 0; }
        .total-row.final { font-weight: bold; font-size: 18px; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #666; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .bill-container { border: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer;">Print Bill</button>
        <button onclick="window.close()" style="padding: 10px 20px; background: #dc3545; color: white; border: none; cursor: pointer;">Close</button>
    </div>

    <div class="bill-container">
        <!-- Header -->
        <div class="header">
            <h1>RESTAURANT POS</h1>
            <p>123 Main Street, Bengaluru</p>
            <p>Phone: +91 1234567890</p>
            <p>GSTIN: 29ABCDE1234F1Z5</p>
        </div>
        
        <!-- Bill Info -->
        <div class="bill-info">
            <div>
                <p><strong>Bill #:</strong> <?php echo $bill['id']; ?></p>
                <p><strong>Order #:</strong> <?php echo $bill['order_id']; ?></p>
                <p><strong>Table:</strong> <?php echo $bill['table_number']; ?></p>
            </div>
            <div style="text-align: right;">
                <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($bill['created_at'])); ?></p>
                <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($bill['created_at'])); ?></p>
                <p><strong>Staff:</strong> <?php echo $bill['staff_name']; ?></p>
            </div>
        </div>
        
        <!-- Customer Info -->
        <div style="margin-bottom: 20px;">
            <p><strong>Customer:</strong> <?php echo htmlspecialchars($bill['customer_name']); ?></p>
        </div>
        
        <!-- Items Table -->
        <table class="items-table">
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
                    <td>$<?php echo number_format($item['total'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Totals -->
        <div class="total-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>$<?php echo number_format($bill['bill_amount'], 2); ?></span>
            </div>
            <div class="total-row">
                <span>Tax (10%):</span>
                <span>$<?php echo number_format($bill['tax'], 2); ?></span>
            </div>
            <div class="total-row">
                <span>Discount:</span>
                <span>-$<?php echo number_format($bill['discount'], 2); ?></span>
            </div>
            <div class="total-row final">
                <span>Total Amount:</span>
                <span>$<?php echo number_format($bill['final_amount'], 2); ?></span>
            </div>
            <div class="total-row">
                <span>Payment Status:</span>
                <span style="font-weight: bold; color: <?php echo $bill['payment_status'] == 'paid' ? 'green' : 'red'; ?>">
                    <?php echo strtoupper($bill['payment_status']); ?>
                </span>
            </div>
            <?php if ($bill['payment_status'] == 'paid'): ?>
            <div class="total-row">
                <span>Payment Method:</span>
                <span><?php echo strtoupper($bill['payment_method']); ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>Thank you for dining with us!</p>
            <p>** This is a computer-generated bill **</p>
            <p>Visit Again!</p>
        </div>
    </div>
</body>
</html>