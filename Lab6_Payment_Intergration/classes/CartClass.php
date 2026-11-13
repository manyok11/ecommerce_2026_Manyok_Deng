<?php
// CartClass.php - Model for the cart table
// All SQL for cart operations lives here.
// Cart rows are tied to IP address so guests can shop without an account.
// The column names match the DB schema: p_id, ip_add, c_id, qty.

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database {

    // Returns true if this product is already in the cart for this IP.
    public function isInCart($productId, $ip) {
        $row = $this->fetchOne(
            'SELECT p_id FROM cart WHERE p_id = ? AND ip_add = ? LIMIT 1',
            [(int)$productId, $ip]
        );
        return $row !== false;
    }

    // Adds a product to the cart. c_id is optional (null for guests).
    public function addToCart($productId, $qty, $ip, $customerId = null) {
        return $this->execute(
            'INSERT INTO cart (p_id, ip_add, c_id, qty) VALUES (?, ?, ?, ?)',
            [(int)$productId, $ip, $customerId, (int)$qty]
        );
    }

    // Returns all cart rows for this IP with product details joined.
    public function getCartItems($ip) {
        $sql = 'SELECT cart.p_id, cart.qty,
                       products.product_title, products.product_price,
                       products.product_image
                FROM   cart
                JOIN   products ON cart.p_id = products.product_id
                WHERE  cart.ip_add = ?';
        return $this->fetchAll($sql, [$ip]);
    }

    // Returns the total number of items (rows) in the cart for this IP.
    public function getCartCount($ip) {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM cart WHERE ip_add = ?', [$ip]);
        return (int)($row['n'] ?? 0);
    }

    // Returns the total price for all items in the cart.
    public function getCartTotal($ip) {
        $items = $this->getCartItems($ip);
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float)$item['product_price'] * (int)$item['qty'];
        }
        return $total;
    }

    // Removes one product from the cart for this IP.
    public function removeFromCart($productId, $ip) {
        return $this->execute(
            'DELETE FROM cart WHERE p_id = ? AND ip_add = ?',
            [(int)$productId, $ip]
        );
    }

    // Updates the quantity of a product in the cart.
    // Quantity must be at least 1.
    public function updateQty($productId, $newQty, $ip) {
        if ((int)$newQty < 1) return false;
        return $this->execute(
            'UPDATE cart SET qty = ? WHERE p_id = ? AND ip_add = ?',
            [(int)$newQty, (int)$productId, $ip]
        );
    }

    // Removes all cart rows for this IP — used after checkout.
    public function clearCart($ip) {
        return $this->execute('DELETE FROM cart WHERE ip_add = ?', [$ip]);
    }

    // Process payment and record the order in a transaction.
    // Steps:
    // 1. Generate invoice number
    // 2. INSERT into orders table
    // 3. Copy cart rows into orderdetails table
    // 4. DELETE from cart
    // 5. Return the new order_id
    public function processPayment($customerId, $ip, $reference, $amount) {
        $conn = $this->getConnection();
        
        try {
            // Start transaction
            $conn->beginTransaction();
            
            // 1. Generate unique invoice number
            $invoiceNo = 'INV-' . date('Ymd') . '-' . mt_rand(100000, 999999);
            
            // 2. Insert into orders table
            $stmt = $conn->prepare(
                'INSERT INTO orders (customer_id, invoice_no, order_date, order_status, 
                 payment_reference, amount, created_at)
                 VALUES (?, ?, NOW(), ?, ?, ?, NOW())'
            );
            $stmt->execute([
                (int)$customerId,
                $invoiceNo,
                'paid',
                $reference,
                (float)$amount
            ]);
            
            $orderId = (int)$conn->lastInsertId();
            
            // 3. Copy cart items to orderdetails
            $cartItems = $this->getCartItems($ip);
            if (empty($cartItems)) {
                throw new Exception('Cart is empty');
            }
            
            $stmt = $conn->prepare(
                'INSERT INTO orderdetails (order_id, product_id, qty, price)
                 VALUES (?, ?, ?, ?)'
            );
            
            foreach ($cartItems as $item) {
                $stmt->execute([
                    $orderId,
                    (int)$item['p_id'],
                    (int)$item['qty'],
                    (float)$item['product_price']
                ]);
            }
            
            // 4. Clear the cart
            $this->clearCart($ip);
            
            // Commit transaction
            $conn->commit();
            
            return $orderId;
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollBack();
            // Log the real reason for failure
            $logFile = dirname(__DIR__) . '/error/error.log';
            $entry   = sprintf("[%s] processPayment FAILED: %s | customer_id=%s | ip=%s | reference=%s\n",
                date('Y-m-d H:i:s'), $e->getMessage(), $customerId, $ip, $reference);
            @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
            return false;
        }
    }

    // Fetch complete order details by order ID with joined product information.
    public function getOrderById($orderId) {
        $sql = 'SELECT o.order_id, o.invoice_no, o.order_date, o.order_status,
                       o.payment_reference, o.amount,
                       c.customer_name, c.customer_email, c.customer_contact,
                       c.customer_country, c.customer_city
                FROM   orders o
                JOIN   customer c ON o.customer_id = c.customer_id
                WHERE  o.order_id = ? LIMIT 1';
        
        $order = $this->fetchOne($sql, [(int)$orderId]);
        
        if (!$order) return false;
        
        // Fetch order items
        $itemsSql = 'SELECT od.qty, od.price,
                            p.product_title, p.product_image
                     FROM   orderdetails od
                     JOIN   products p ON od.product_id = p.product_id
                     WHERE  od.order_id = ?';
        
        $order['items'] = $this->fetchAll($itemsSql, [(int)$orderId]);
        
        return $order;
    }

    // Get all orders for a specific customer
    public function getCustomerOrders($customerId) {
        $sql = 'SELECT order_id, invoice_no, order_date, order_status, amount
                FROM   orders
                WHERE  customer_id = ?
                ORDER  BY order_date DESC';
        
        return $this->fetchAll($sql, [(int)$customerId]);
    }
}
