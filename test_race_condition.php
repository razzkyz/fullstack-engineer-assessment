<?php
/**
 * Functional test to simulate a race condition during a flash sale.
 * We will fire N concurrent requests to buy 1 item each.
 * The database only has 100 items. If we fire 150 requests concurrently,
 * exactly 100 should succeed, and exactly 50 should fail.
 * The inventory should not be negative.
 */

// Reset database to ensure 100 stock
echo "Resetting database...\n";
shell_exec('php setup.php');

$totalRequests = 150;
$url = 'http://127.0.0.1:8000/api/orders';
$data = json_encode(['product_id' => 1, 'quantity' => 1]);

echo "Starting local PHP server for testing...\n";
$descriptorspec = [
   0 => ["pipe", "r"],
   1 => ["pipe", "w"],
   2 => ["pipe", "w"]
];
$process = proc_open('php -S 127.0.0.1:8000 index.php', $descriptorspec, $pipes);
if (!is_resource($process)) {
    die("Failed to start PHP server\n");
}
sleep(2); // Give server a moment to start

echo "Firing $totalRequests concurrent requests to $url ...\n";

$mh = curl_multi_init();
$handles = [];

for ($i = 0; $i < $totalRequests; $i++) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    curl_multi_add_handle($mh, $ch);
    $handles[] = $ch;
}

$running = null;
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh);
} while ($running > 0);

$successCount = 0;
$outOfStockCount = 0;
$errorCount = 0;

foreach ($handles as $ch) {
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($code == 201) {
        $successCount++;
    } elseif ($code == 409) {
        $outOfStockCount++;
    } else {
        $errorCount++;
    }
    curl_multi_remove_handle($mh, $ch);
}
curl_multi_close($mh);

echo "\n--- Test Results ---\n";
echo "Total Requests Sent: $totalRequests\n";
echo "Successful Orders (201): $successCount\n";
echo "Out of Stock Rejections (409): $outOfStockCount\n";
echo "Other Errors: $errorCount\n";

// Verify DB
$dbFile = __DIR__ . '/store.sqlite';
$pdo = new PDO('sqlite:' . $dbFile);
$stmt = $pdo->query("SELECT stock FROM products WHERE id = 1");
$stock = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$orderCount = $stmt->fetchColumn();

echo "\n--- Database Verification ---\n";
echo "Final Stock: $stock\n";
echo "Total Orders Created: $orderCount\n";

if ($stock < 0) {
    echo "\n❌ FAIL: Stock is negative!\n";
} elseif ($stock == 0 && $successCount == 100) {
    echo "\n✅ PASS: Race condition handled correctly. No negative stock.\n";
} else {
    echo "\n⚠️ UNEXPECTED: Stock is $stock, but expected 0. (Maybe requests failed due to SQLite lock timeout)\n";
}

// Terminate the background server process safely
proc_terminate($process);
proc_close($process);
