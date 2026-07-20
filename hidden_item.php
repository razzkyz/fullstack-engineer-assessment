<?php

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

// Find starting position 'X'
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
    die("Starting position 'X' not found.\n");
}

$probableLocations = [];

// A steps North (y decreases)
// B steps East (x increases)
// C steps South (y increases)

// We iterate through all possible valid combinations of A, B, C > 0
$maxSteps = max($rows, $cols);

for ($A = 1; $A <= $maxSteps; $A++) {
    for ($B = 1; $B <= $maxSteps; $B++) {
        for ($C = 1; $C <= $maxSteps; $C++) {
            
            $valid = true;
            $currX = $startX;
            $currY = $startY;

            // Move North A steps
            for ($step = 0; $step < $A; $step++) {
                $currY--;
                if ($currY < 0 || $grid[$currY][$currX] === '#') {
                    $valid = false;
                    break;
                }
            }

            if (!$valid) continue;

            // Move East B steps
            for ($step = 0; $step < $B; $step++) {
                $currX++;
                if ($currX >= $cols || $grid[$currY][$currX] === '#') {
                    $valid = false;
                    break;
                }
            }

            if (!$valid) continue;

            // Move South C steps
            for ($step = 0; $step < $C; $step++) {
                $currY++;
                if ($currY >= $rows || $grid[$currY][$currX] === '#') {
                    $valid = false;
                    break;
                }
            }

            if ($valid) {
                // Ensure it lands on a clear path or 'X'
                if ($grid[$currY][$currX] === '.' || $grid[$currY][$currX] === 'X') {
                    $key = "$currX,$currY";
                    $probableLocations[$key] = ['x' => $currX, 'y' => $currY];
                }
            }
        }
    }
}

echo "Probable Item Locations:\n";
foreach ($probableLocations as $loc) {
    echo "- (" . $loc['x'] . ", " . $loc['y'] . ")\n";
}

echo "\nGrid with probable locations marked as '$':\n";
for ($i = 0; $i < $rows; $i++) {
    for ($j = 0; $j < $cols; $j++) {
        $key = "$j,$i";
        if (isset($probableLocations[$key])) {
            echo '$';
        } else {
            echo $grid[$i][$j];
        }
    }
    echo "\n";
}
