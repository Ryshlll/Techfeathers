<?php
// models/OrderModel.php
require_once __DIR__ . '/BaseModel.php';

class OrderModel extends BaseModel {
    public function getProducts() {
        return $this->db->query('SELECT * FROM products WHERE available_quantity > 0 ORDER BY category, name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function placeOrder($userId, $productId, $quantity) {
        $stmt = $this->db->prepare('INSERT INTO orders (user_id, product_id, quantity) VALUES (?, ?, ?)');
        return $stmt->execute([$userId, $productId, $quantity]);
    }

    public function getAllOrders() {
        return $this->db->query('
            SELECT o.*, p.name as product_name, p.price, u.name as user_name, u.email as user_email
            FROM orders o
            JOIN products p ON p.id = o.product_id
            JOIN users u ON u.id = o.user_id
            ORDER BY o.order_date DESC
        ')->fetchAll(PDO::FETCH_ASSOC);
    }


    public function updateOrderStatus($orderId, $status) {
        $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $orderId]);
    }

    // Update customer and product for an order
    public function updateOrderDetails($orderId, $userId, $productId) {
        $stmt = $this->db->prepare('UPDATE orders SET user_id = ?, product_id = ? WHERE id = ?');
        return $stmt->execute([$userId, $productId, $orderId]);
    }

    public function getUserOrders($userId) {
        $stmt = $this->db->prepare('
            SELECT o.*, p.name as product_name, p.price
            FROM orders o
            JOIN products p ON p.id = o.product_id
            WHERE o.user_id = ?
            ORDER BY o.order_date DESC
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>