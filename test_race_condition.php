<?php
// Test race condition untuk flash sale
// Simulasi 150 order serentak, padahal stok cuma 100
// Yang harusnya terjadi: 100 berhasil, 50 ditolak, stok akhir = 0

// Reset dulu stok ke 100
echo "Reset database...\n";
shell_exec('php setup.php');

$total   = 150;
$url     = 'http://127.0.0.1:8000/api/orders';
$payload = json_encode(['product_id' => 1, 'quantity' => 1]);

echo "Pastikan server sudah berjalan di terminal lain:\n";
echo "php -S 127.0.0.1:8000 index.php\n\n";
sleep(1);

echo "Mengirim $total request secara bersamaan...\n";

$sukses   = 0;
$habis    = 0;
$gagal    = 0;

// Kirim request dalam batch 10 sekaligus
// (PHP built-in server single-threaded, jadi dibatching biar tidak crash)
$batchSize = 10;

for ($b = 0; $b < $total; $b += $batchSize) {
    $mh      = curl_multi_init();
    $handles = [];

    for ($i = 0; $i < $batchSize; $i++) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload)
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }

    // Tunggu semua request di batch ini selesai
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh);
    } while ($running > 0);

    foreach ($handles as $ch) {
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($code == 201) {
            $sukses++;
        } elseif ($code == 409) {
            $habis++;
        } else {
            $gagal++;
        }
        curl_multi_remove_handle($mh, $ch);
    }

    curl_multi_close($mh);
}

echo "\n=== Hasil Test ===\n";
echo "Total request  : $total\n";
echo "Berhasil (201) : $sukses\n";
echo "Stok habis (409): $habis\n";
echo "Error lain     : $gagal\n";

// Cek langsung ke database
$pdo    = new PDO('sqlite:' . __DIR__ . '/store.sqlite');
$stock  = $pdo->query("SELECT stock FROM products WHERE id = 1")->fetchColumn();
$orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

echo "\n=== Cek Database ===\n";
echo "Sisa stok      : $stock\n";
echo "Total order    : $orders\n";

if ($stock < 0) {
    echo "\nFAIL: stok negatif, ada race condition yang lolos!\n";
} elseif ($stock == 0 && $sukses == 100) {
    echo "\nPASS: race condition berhasil ditangani, stok tidak negatif.\n";
}
