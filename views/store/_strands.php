<?php
/** Hanging thread braids, drawn from three colours each. */
if (!function_exists('strand')) {
    function strand(int $x, int $n, array $c, string $tassel, int $i): string {
        $s = "<g class=\"strand\" style=\"--i:$i\"><path d=\"M$x -40V10\" stroke=\"{$c[0]}\" stroke-width=\"9\"/>";
        for ($k = 0; $k < $n; $k++) {
            [$y, $side] = [$k * 10, $k % 2 ? 1 : -1];
            $s .= '<ellipse cx="' . ($x + 4.5 * $side) . "\" cy=\"$y\" rx=\"10\" ry=\"5.6\" fill=\"{$c[$k % 3]}\" transform=\"rotate(" . (-42 * $side) . ' ' . ($x + 4.5 * $side) . " $y)\"/>";
        }
        for ($k = 6 + $i % 3; $k < $n - 2; $k += 9) $s .= "<circle cx=\"$x\" cy=\"" . $k * 10 . '" r="5.5" fill="#fff"/><circle cx="' . ($x - 1.5) . '" cy="' . ($k * 10 - 1.5) . '" r="1.600" fill="#e9dcec"/>';
        $y = $n * 10;
        for ($f = -5; $f <= 5; $f++) $s .= '<path d="M' . ($x + $f) . " $y Q" . ($x + $f * 2) . ' ' . ($y + 22) . ' ' . ($x + $f * 2.6) . ' ' . ($y + 50 - abs($f)) . "\" stroke=\"$tassel\" stroke-width=\"3.200\" fill=\"none\" stroke-linecap=\"round\"/>";
        $s .= "<rect x=\"" . ($x - 8) . "\" y=\"" . ($y - 5) . "\" width=\"16\" height=\"10\" rx=\"4\" fill=\"#f4a51c\"/>";
        return $s . '</g>';
    }
}
?>
<svg class="strands" viewBox="0 0 250 620" aria-hidden="true" preserveAspectRatio="xMidYMin meet">
<?= strand(25, 30, ['#f4a51c', '#ffd15c', '#f07a1a'], '#2b1838', 0) ?>
<?= strand(75, 46, ['#0d7c79', '#37b5a8', '#ffffff'], '#f4a51c', 1) ?>
<?= strand(125, 37, ['#2b1838', '#6b2fa0', '#b98be0'], '#37b5a8', 2) ?>
<?= strand(175, 52, ['#ffffff', '#ff9ac4', '#f4a51c'], '#6b2fa0', 3) ?>
<?= strand(225, 41, ['#3f9b3a', '#a5d64c', '#ffd15c'], '#ffffff', 4) ?>
</svg>
