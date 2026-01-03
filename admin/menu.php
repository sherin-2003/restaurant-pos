<?php
require_once '../config/auth.php';
require_once '../config/database.php';
redirectIfNotAdmin();

$pageTitle = "Manage Menu";
include '../includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        
        $stmt = $pdo->prepare("INSERT INTO menu (name, description, price, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category]);
        $success = "Menu item added successfully!";
    }
    
    if (isset($_POST['update'])) {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE menu SET name = ?, price = ?, category = ?, is_available = ? WHERE id = ?");
        $stmt->execute([$name, $price, $category, $is_available, $id]);
        $success = "Menu item updated successfully!";
    }
    
    if (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM menu WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Menu item deleted successfully!";
    }
}

// Fetch all menu items
$stmt = $pdo->query("SELECT * FROM menu ORDER BY category, name");
$menuItems = $stmt->fetchAll();
?>

<div class="container mt-4">
    <h1 class="mb-4">Manage Menu</h1>
    
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <!-- Add New Item Form -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Add New Menu Item</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="name" placeholder="Item Name" required>
                </div>
                <div class="col-md-3">
                    <input type="number" step="0.01" class="form-control" name="price" placeholder="Price" required>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="category" required>
                        <option value="">Select Category</option>
                        <option value="Appetizer">Appetizer</option>
                        <option value="Main Course">Main Course</option>
                        <option value="Dessert">Dessert</option>
                        <option value="Beverage">Beverage</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add" class="btn btn-primary w-100">Add Item</button>
                </div>
                <div class="col-12">
                    <textarea class="form-control" name="description" placeholder="Description" rows="2"></textarea>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Menu Items Table -->
    <div class="card">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">Current Menu Items</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Price</th>
                            <th>Category</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menuItems as $item): ?>
                        <tr>
                            <td><?php echo $item['id']; ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['category']; ?></td>
                            <td>
                                <?php if ($item['is_available']): ?>
                                    <span class="badge bg-success">Yes</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">No</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <!-- Update Form -->
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $item['id']; ?>">
                                            Edit
                                        </button>
                                        <button type="submit" name="delete" class="btn btn-danger" onclick="return confirm('Delete this item?')">Delete</button>
                                    </div>
                                </form>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editModal<?php echo $item['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST">
                                                <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Menu Item</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label>Name</label>
                                                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($item['name']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label>Price</label>
                                                        <input type="number" step="0.01" class="form-control" name="price" value="<?php echo $item['price']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label>Category</label>
                                                        <select class="form-select" name="category" required>
                                                            <option value="Appetizer" <?php echo $item['category'] == 'Appetizer' ? 'selected' : ''; ?>>Appetizer</option>
                                                            <option value="Main Course" <?php echo $item['category'] == 'Main Course' ? 'selected' : ''; ?>>Main Course</option>
                                                            <option value="Dessert" <?php echo $item['category'] == 'Dessert' ? 'selected' : ''; ?>>Dessert</option>
                                                            <option value="Beverage" <?php echo $item['category'] == 'Beverage' ? 'selected' : ''; ?>>Beverage</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3 form-check">
                                                        <input type="checkbox" class="form-check-input" name="is_available" id="available<?php echo $item['id']; ?>" <?php echo $item['is_available'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="available<?php echo $item['id']; ?>">Available</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="update" class="btn btn-primary">Save Changes</button>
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
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include '../includes/footer.php'; ?>