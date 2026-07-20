<?php
// Grid peta permainan
// # = tembok/penghalang
// . = jalan bisa dilewati
// X = posisi awal pemain

$grid = [
    "########",
    "#......#",
    "#.###..#",
    "#...#.##",
    "#X#....#",
    "########"
];

$rows = count($grid);
$cols = strlen($grid[0]);

$startX = -1;
$startY = -1;

// Cari posisi awal pemain (X)
for ($i = 0; $i < $rows; $i++) {
    for ($j = 0; $j < $cols; $j++) {
        if ($grid[$i][$j] === 'X') {
            $startX = $j;
            $startY = $i;
            break 2;
        }
    }
}

if ($startX === -1) {
    die("Posisi awal 'X' tidak ditemukan di grid.\n");
}

$found = [];

// Coba semua kemungkinan gerakan: North A langkah, East B langkah, South C langkah
// A, B, C harus >= 1
$maxSteps = max($rows, $cols);

for ($A = 1; $A <= $maxSteps; $A++) {
    for ($B = 1; $B <= $maxSteps; $B++) {
        for ($C = 1; $C <= $maxSteps; $C++) {

            $ok = true;
            $x  = $startX;
            $y  = $startY;

            // Gerak ke Utara sebanyak A langkah
            for ($s = 0; $s < $A; $s++) {
                $y--;
                if ($y < 0 || $grid[$y][$x] === '#') {
                    $ok = false;
                    break;
                }
            }
            if (!$ok) continue;

            // Gerak ke Timur sebanyak B langkah
            for ($s = 0; $s < $B; $s++) {
                $x++;
                if ($x >= $cols || $grid[$y][$x] === '#') {
                    $ok = false;
                    break;
                }
            }
            if (!$ok) continue;

            // Gerak ke Selatan sebanyak C langkah
            for ($s = 0; $s < $C; $s++) {
                $y++;
                if ($y >= $rows || $grid[$y][$x] === '#') {
                    $ok = false;
                    break;
                }
            }

            // Kalau semua langkah valid dan posisi akhir adalah jalan terbuka
            if ($ok && ($grid[$y][$x] === '.' || $grid[$y][$x] === 'X')) {
                $found["$x,$y"] = ['x' => $x, 'y' => $y];
            }
        }
    }
}

echo "Kemungkinan lokasi item tersembunyi:\n";
foreach ($found as $loc) {
    echo "- (" . $loc['x'] . ", " . $loc['y'] . ")\n";
}

// Tampilkan grid dengan lokasi yang mungkin ditandai '$'
echo "\nPeta (lokasi kemungkinan ditandai '\$'):\n";
for ($i = 0; $i < $rows; $i++) {
    for ($j = 0; $j < $cols; $j++) {
        echo isset($found["$j,$i"]) ? '$' : $grid[$i][$j];
    }
    echo "\n";
}
