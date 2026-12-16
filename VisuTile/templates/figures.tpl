<?php

declare(strict_types=1);

// Visu Tile - template "Key figures": key figures, values with target range and a curve of the last hours.
//
// How the tile script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: refresh
//
// Enter the IDs of your variables below. With 0 the template shows sample values.

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// Key figures: label, variable (0 = sample value), unit, sub line
$figures = [
    ['label' => 'Leistung', 'id' => 0, 'sample' => 1950, 'unit' => ' W', 'sub' => 'aktuell'],
    ['label' => 'Energie', 'id' => 0, 'sample' => 11.4, 'unit' => ' kWh', 'sub' => 'heute'],
    ['label' => 'Autarkie', 'id' => 0, 'sample' => 78, 'unit' => ' %', 'sub' => 'heute'],
];
// Values with target range: scale min/max, target range from/to (null = without target range)
$ranges = [
    ['label' => 'Temperatur', 'id' => 0, 'sample' => 21.5, 'unit' => ' °C', 'min' => 10, 'max' => 30, 'from' => 19, 'to' => 23],
    ['label' => 'Luftfeuchte', 'id' => 0, 'sample' => 64, 'unit' => ' %', 'min' => 0, 'max' => 100, 'from' => 40, 'to' => 60],
    ['label' => 'Batterie', 'id' => 0, 'sample' => 85, 'unit' => ' %', 'min' => 0, 'max' => 100, 'from' => null, 'to' => null],
];
// Curve: logged variable (0 = sample curve), hours back, target range of the curve
$curve = ['label' => 'Temperatur', 'id' => 0, 'hours' => 24, 'unit' => ' °C', 'from' => 19, 'to' => 23];

// ---------- 1. Clicks ----------
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'refresh':
            // nothing to do, the values are read again below
            break;
    }
}

// ---------- 2. Read values ----------
$read = fn (array $item): float => ($item['id'] > 0) ? (float) GetValue($item['id']) : (float) $item['sample'];
// Numbers: raw value in data-wwx-number, wwx.js shows it in the language of the visu (1.950,5 / 1,950.5)
$format = function (float $value): string {
    $digits = (floor($value) == $value) ? 0 : 1;
    return '<span data-wwx-number="' . $value . '" data-wwx-digits="' . $digits . '">' . number_format($value, $digits, ',', '.') . '</span>';
};

// Points of the curve: from the archive if a logged variable is set, otherwise a sample curve
$points = [];
if ($curve['id'] > 0) {
    $archive = IPS_GetInstanceListByModuleID('{43192F0B-135B-4CE7-A0A7-1475603F3060}')[0];
    foreach (array_reverse(AC_GetLoggedValues($archive, $curve['id'], time() - $curve['hours'] * 3600, time(), 0)) as $row) {
        $points[] = (float) $row['Value'];
    }
}
if ($points === []) {
    $points = [18.4, 18.1, 17.9, 18.6, 19.8, 20.9, 21.6, 21.9, 21.4, 20.8, 21.2, 21.5];
}

// ---------- 3. Build the content ----------
// Key figures: label at the top, value with unit, sub line; the cards wrap by themselves
$html = '<div class="wwx-kpi">';
foreach ($figures as $figure) {
    $html .= '<div><span class="wwx-kpi-label">' . htmlspecialchars($figure['label']) . '</span>'
        . '<b>' . $format($read($figure)) . '<small>' . htmlspecialchars($figure['unit']) . '</small></b>'
        . '<i>' . htmlspecialchars($figure['sub']) . '</i></div>';
}
$html .= '</div>';

// Values with target range: label row and bar; outside the target range the bar shows the warning color
foreach ($ranges as $range) {
    $value = $read($range);
    $percent = fn (float $v): string => round(max(0, min(100, ($v - $range['min']) / ($range['max'] - $range['min']) * 100)), 1) . '%';
    $style = '--wwx-range-value: ' . $percent($value);
    $class = '';
    if ($range['from'] !== null) {
        $style .= '; --wwx-range-from: ' . $percent($range['from']) . '; --wwx-range-to: ' . $percent($range['to']);
        $class = (($value < $range['from']) || ($value > $range['to'])) ? ' warn' : '';
    }
    $html .= '<div class="wwx-label"><span>' . htmlspecialchars($range['label']) . '</span><b>' . $format($value) . '<small>' . htmlspecialchars($range['unit']) . '</small></b></div>'
        . '<div class="wwx-range' . $class . '" style="' . $style . '"></div>';
}

// Curve: polyline in a 300 x 40 box, the band marks the target range
$low = min(min($points), $curve['from']) - 1;
$high = max(max($points), $curve['to']) + 1;
$y = fn (float $v): float => round(40 - ($v - $low) / ($high - $low) * 40, 1);
$line = [];
foreach ($points as $index => $point) {
    $line[] = round($index / max(1, count($points) - 1) * 300, 1) . ',' . $y($point);
}
$html .= '<div class="wwx-label"><span>' . htmlspecialchars($curve['label']) . ' <i>' . $curve['hours'] . ' Std.</i></span>'
    . '<b>' . $format(end($points)) . '<small>' . htmlspecialchars($curve['unit']) . '</small></b></div>'
    . '<svg class="wwx-spark" viewBox="0 0 300 40" preserveAspectRatio="none">'
    . '<rect class="band" x="0" y="' . $y($curve['to']) . '" width="300" height="' . round($y($curve['from']) - $y($curve['to']), 1) . '"/>'
    . '<polyline class="line" fill="none" points="' . implode(' ', $line) . '"/>'
    . '</svg>';

// Footer with refresh button
$html .= '<div class="wwx-foot"><span class="wwx-time">Stand ' . date('H:i') . ' Uhr</span>'
    . '<button type="button" class="wwx-refresh" data-refresh="refresh" title="Aktualisieren"></button></div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// Refresh: so that the tile shows changes by itself, add an event "on change" per variable to this script, or a timer
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
