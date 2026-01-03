-- Sample data for restaurant_db

-- Insert sample users (passwords are hashed with password_hash('password', PASSWORD_DEFAULT))
INSERT INTO users (username, password, role, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System Administrator'),
('john', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'John Smith'),
('sarah', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Sarah Johnson'),
('mike', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Mike Wilson');

-- Insert comprehensive menu
INSERT INTO menu (name, description, price, category) VALUES
-- Appetizers
('Garlic Bread', 'Toasted bread with garlic butter and herbs', 5.99, 'Appetizer'),
('Bruschetta', 'Toasted bread topped with tomatoes, garlic, and basil', 7.99, 'Appetizer'),
('Chicken Wings', 'Crispy chicken wings with buffalo sauce', 10.99, 'Appetizer'),
('Spring Rolls', 'Crispy vegetable spring rolls with sweet chili sauce', 6.99, 'Appetizer'),
('Nachos', 'Tortilla chips with cheese, jalapeños, and salsa', 8.99, 'Appetizer'),

-- Main Course
('Margherita Pizza', 'Classic pizza with tomato sauce and mozzarella', 12.99, 'Main Course'),
('Pepperoni Pizza', 'Pizza with pepperoni and extra cheese', 14.99, 'Main Course'),
('Grilled Chicken Burger', 'Burger with grilled chicken and fresh vegetables', 11.99, 'Main Course'),
('Beef Steak', 'Grilled beef steak with pepper sauce', 22.99, 'Main Course'),
('Grilled Salmon', 'Atlantic salmon with lemon butter sauce', 18.99, 'Main Course'),
('Vegetable Pasta', 'Pasta with mixed vegetables in tomato sauce', 13.99, 'Main Course'),
('Chicken Biryani', 'Fragrant rice with chicken and spices', 15.99, 'Main Course'),
('Fish and Chips', 'Beer-battered fish with french fries', 16.99, 'Main Course'),

-- Desserts
('Chocolate Cake', 'Rich chocolate cake with ganache', 6.99, 'Dessert'),
('Cheesecake', 'New York style cheesecake', 7.99, 'Dessert'),
('Ice Cream Sundae', 'Vanilla ice cream with chocolate sauce', 5.99, 'Dessert'),
('Apple Pie', 'Warm apple pie with cinnamon', 6.49, 'Dessert'),
('Tiramisu', 'Classic Italian coffee dessert', 8.99, 'Dessert'),

-- Beverages
('Orange Juice', 'Freshly squeezed orange juice', 3.99, 'Beverage'),
('Mango Lassi', 'Yogurt-based mango drink', 4.99, 'Beverage'),
('Coca Cola', 'Regular or diet', 2.99, 'Beverage'),
('Coffee', 'Freshly brewed coffee', 2.49, 'Beverage'),
('Tea', 'Black or green tea', 2.49, 'Beverage'),
('Mineral Water', '500ml bottled water', 1.99, 'Beverage');

-- Insert sample orders
INSERT INTO orders (table_number, customer_name, status, total_amount, served_by, created_at) VALUES
(5, 'Rajesh Kumar', 'served', 45.97, 2, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(3, 'Walk-in Customer', 'ready', 28.97, 3, DATE_SUB(NOW(), INTERVAL 45 MINUTE)),
(8, 'Priya Sharma', 'preparing', 34.98, 2, DATE_SUB(NOW(), INTERVAL 30 MINUTE)),
(12, 'Walk-in Customer', 'pending', 18.99, 3, DATE_SUB(NOW(), INTERVAL 15 MINUTE)),
(2, 'Amit Patel', 'served', 52.96, 2, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(6, 'Walk-in Customer', 'served', 24.98, 3, DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- Insert order items
INSERT INTO order_items (order_id, menu_id, quantity, price) VALUES
(1, 1, 2, 5.99),  -- 2x Garlic Bread
(1, 7, 1, 12.99), -- 1x Margherita Pizza
(1, 22, 3, 3.99), -- 3x Orange Juice

(2, 8, 1, 14.99), -- 1x Pepperoni Pizza
(2, 25, 2, 2.99), -- 2x Coca Cola

(3, 10, 1, 18.99), -- 1x Grilled Salmon
(3, 23, 2, 4.99),  -- 2x Mango Lassi
(3, 18, 1, 6.99),  -- 1x Chocolate Cake

(4, 11, 1, 13.99), -- 1x Vegetable Pasta
(4, 24, 1, 2.49),  -- 1x Coffee

(5, 9, 2, 22.99),  -- 2x Beef Steak
(5, 21, 3, 5.99),  -- 3x Ice Cream Sundae

(6, 6, 1, 10.99),  -- 1x Chicken Wings
(6, 7, 1, 12.99);  -- 1x Margherita Pizza

-- Insert sample bills
INSERT INTO bills (order_id, bill_amount, tax, discount, final_amount, payment_method, payment_status) VALUES
(1, 45.97, 4.60, 0, 50.57, 'card', 'paid'),
(5, 52.96, 5.30, 5.00, 53.26, 'cash', 'paid'),
(6, 24.98, 2.50, 0, 27.48, 'upi', 'paid');