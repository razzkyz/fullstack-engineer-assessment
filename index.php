<?php
header('Content-Type: application/json');

// Helper buat kirim response JSON
function sendResponse($code, $data) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = $_SERVER['REQUEST_URI'] ?? '/';

// Routing sederhana
if ($method === 'GET' && strpos($uri, '/api/products') !== false) {
    handleGetProducts();
} elseif ($method === 'POST' && strpos($uri, '/api/orders') !== false) {
    handleCreateOrder();
} else {
    sendResponse(404, ['error' => 'Endpoint tidak ditemukan']);
}

// GET /api/products - ambil daftar semua produk beserta sisa stok
function handleGetProducts() {
    $pdo = new PDO('sqlite:' . __DIR__ . '/store.sqlite', null, null, [
        PDO::ATTR_TIMEOUT => 5
    ]);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt     = $pdo->query("SELECT id, name, price, stock FROM products");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    sendResponse(200, ['products' => $products]);
}

// POST /api/orders - buat order baru (dipakai saat flash sale)
function handleCreateOrder() {
    $input = file_get_contents('php://input');
    $data  = json_decode($input, true);


    // Validasi input
    if (empty($data['product_id']) || empty($data['quantity'])) {
        sendResponse(400, ['error' => 'product_id dan quantity wajib diisi']);
    }

    $productId = (int) $data['product_id'];
    $quantity  = (int) $data['quantity'];

    if ($quantity <= 0) {
        sendResponse(400, ['error' => 'quantity harus lebih dari 0']);
    }

    $dbFile = __DIR__ . '/store.sqlite';

    try {
        // Koneksi ke SQLite, kasih timeout 5 detik biar ga langsung error kalau DB lagi sibuk
        $pdo = new PDO('sqlite:' . $dbFile, null, null, [PDO::ATTR_TIMEOUT => 5]);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->beginTransaction();

        // Update stok secara atomic - ini yang mencegah race condition
        // Query ini hanya berhasil kalau stok masih cukup
        $stmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty");
        $stmt->execute([':qty' => $quantity, ':id' => $productId]);

        if ($stmt->rowCount() === 0) {
            // Cek apakah produknya ada atau memang stoknya habis
            $check = $pdo->prepare("SELECT stock FROM products WHERE id = :id");
            $check->execute([':id' => $productId]);
            $product = $check->fetch(PDO::FETCH_ASSOC);

            $pdo->rollBack();

            if (!$product) {
                sendResponse(404, ['error' => 'Produk tidak ditemukan']);
            } else {
                sendResponse(409, ['error' => 'Stok tidak mencukupi']);
            }
        }

        // Buat order baru
        $pdo->exec("INSERT INTO orders DEFAULT VALUES");
        $orderId = $pdo->lastInsertId();

        // Simpan item yang dipesan
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity) VALUES (:order_id, :product_id, :qty)");
        $stmt->execute([':order_id' => $orderId, ':product_id' => $productId, ':qty' => $quantity]);

        $pdo->commit();

        sendResponse(201, [
            'message'  => 'Order berhasil dibuat',
            'order_id' => $orderId
        ]);

    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Kalau DB lagi terkunci karena terlalu banyak request
        if (strpos($e->getMessage(), 'database is locked') !== false) {
            sendResponse(503, ['error' => 'Server sedang sibuk, coba lagi']);
        }

        sendResponse(500, ['error' => 'Terjadi kesalahan server', 'detail' => $e->getMessage()]);
    }
}
