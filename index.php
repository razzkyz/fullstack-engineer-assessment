<?php
header('Content-Type: application/json');

function sendResponse($statusCode, $data) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = $_SERVER['REQUEST_URI'] ?? '/';

// Simple routing
if ($method === 'POST' && strpos($uri, '/api/orders') !== false) {
    handleCreateOrder();
} else {
    sendResponse(404, ['error' => 'Not Found']);
}

function handleCreateOrder() {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!isset($data['product_id']) || !isset($data['quantity'])) {
        sendResponse(400, ['error' => 'product_id and quantity are required']);
    }

    $productId = (int)$data['product_id'];
    $quantity = (int)$data['quantity'];

    if ($quantity <= 0) {
        sendResponse(400, ['error' => 'quantity must be positive']);
    }

    $dbFile = __DIR__ . '/store.sqlite';
    try {
        // Set a timeout so we don't immediately fail on locked DB during high concurrency
        $pdo = new PDO('sqlite:' . $dbFile, null, null, [
            PDO::ATTR_TIMEOUT => 5 // 5 seconds wait for lock
        ]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->beginTransaction();

        // 1. Atomically update stock. This prevents race conditions in SQLite.
        $stmt = $pdo->prepare("UPDATE products SET stock = stock - :quantity WHERE id = :id AND stock >= :quantity");
        $stmt->execute([
            ':quantity' => $quantity,
            ':id' => $productId
        ]);

        if ($stmt->rowCount() === 0) {
            // Check if product exists vs out of stock
            $checkStmt = $pdo->prepare("SELECT stock FROM products WHERE id = :id");
            $checkStmt->execute([':id' => $productId]);
            $product = $checkStmt->fetch(PDO::FETCH_ASSOC);

            $pdo->rollBack();

            if (!$product) {
                sendResponse(404, ['error' => 'Product not found']);
            } else {
                sendResponse(409, ['error' => 'Insufficient stock']);
            }
        }

        // 2. Insert order
        $pdo->exec("INSERT INTO orders DEFAULT VALUES");
        $orderId = $pdo->lastInsertId();

        // 3. Insert order item
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity) VALUES (:order_id, :product_id, :quantity)");
        $stmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $productId,
            ':quantity' => $quantity
        ]);

        $pdo->commit();

        sendResponse(201, [
            'message' => 'Order created successfully',
            'order_id' => $orderId
        ]);

    } catch (PDOException $e) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        // Handle SQLite busy exceptions which can happen under extreme load even with timeout
        if ($e->getCode() == 'HY000' && strpos($e->getMessage(), 'database is locked') !== false) {
             sendResponse(503, ['error' => 'Service overloaded. Please try again.']);
        }
        
        sendResponse(500, ['error' => 'Internal server error', 'details' => $e->getMessage()]);
    }
}
