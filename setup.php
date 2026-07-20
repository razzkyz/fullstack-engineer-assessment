<?php
// Setup database SQLite untuk keperluan testing
// Jalankan script ini dulu sebelum menjalankan API

$dbFile = __DIR__ . '/store.sqlite';

// Hapus DB lama kalau ada, biar mulai fresh
if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tabel produk
$pdo->exec("CREATE TABLE IF NOT EXISTS products (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    name    TEXT NOT NULL,
    price   REAL NOT NULL,
    stock   INTEGER NOT NULL
)");

// Tabel order
$pdo->exec("CREATE TABLE IF NOT EXISTS orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Tabel item dalam order
$pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    quantity   INTEGER NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
)");

// Masukkan 1 produk untuk flash sale dengan stok 100
$stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)");
$stmt->execute([
    ':name'  => 'Flash Sale Item',
    ':price' => 10.00,
    ':stock' => 100
]);

echo "Database siap, stok produk: 100\n";
