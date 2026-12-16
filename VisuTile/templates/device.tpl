<?php

declare(strict_types=1);

// Visu Tile - template "Device": device picture with state, program, control, progress and key figures.
//
// How the tile script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: device (cmd, pv)
//
// Enter the IDs of your variables below. With 0 the template runs in demo mode: the tile only shows the
// clicked value and switches nothing. "Programm" opens an object: enter the key "program" with your variable
// in the tile instance (list "Objects", section "Open objects"), until then the button stays disabled.

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// Variables to switch (0 = demo mode) and their defaults in demo mode
$variables = [
    'cmd' => ['id' => 0, 'default' => 0],     // integer: 0 = Start, 1 = Stop, 2 = Pause, 3 = Resume
    'pv'  => ['id' => 0, 'default' => 0],     // integer: PV start 0 = off, 1 = on
];
// Values to show (0 = sample value)
$values = [
    'program'   => ['id' => 0, 'sample' => 'Schnell/Mix'],
    'remaining' => ['id' => 0, 'sample' => 38],       // minutes
    'progress'  => ['id' => 0, 'sample' => 62],       // percent
    'power'     => ['id' => 0, 'sample' => 1950],     // W
    'energy'    => ['id' => 0, 'sample' => 0.42],     // kWh
];

// ---------- 1. Clicks ----------
$clicked = [];
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'device':
            foreach ($args as $name => $value) {
                if (!isset($variables[$name])) {
                    continue;
                }
                if (($variables[$name]['id'] > 0) && !RequestAction($variables[$name]['id'], (int) $value)) {
                    continue; // not switched: show the value of the variable
                }
                $clicked[$name] = (int) $value;
            }
            break;
    }
}

// ---------- 2. Read values ----------
// A clicked value counts at once, the device may need a moment to report it
$state = [];
foreach ($variables as $name => $variable) {
    $state[$name] = $clicked[$name] ?? (($variable['id'] > 0) ? (int) GetValue($variable['id']) : $variable['default']);
}
// Numbers raw (the unit follows in the HTML), the program as formatted text of its presentation
$show = [];
foreach ($values as $name => $value) {
    if ($value['id'] === 0) {
        $show[$name] = $value['sample'];
    } else {
        $show[$name] = ($name === 'program') ? GetValueFormatted($value['id']) : GetValue($value['id']);
    }
}
// Off after Stop: picture and progress bar gray; running after Start or Resume
$off = ($state['cmd'] === 1);
$label = [0 => 'Läuft', 1 => 'Aus', 2 => 'Pausiert', 3 => 'Läuft'][$state['cmd']] ?? 'Unbekannt';
$color = [0 => 'is-ok', 1 => 'is-neutral', 2 => 'is-warning', 3 => 'is-ok'][$state['cmd']] ?? 'is-neutral';
// Numbers: raw value in data-wwx-number, wwx.js shows it in the language of the visu (1.950,5 / 1,950.5)
$number = fn (float $value, int $digits): string => '<span data-wwx-number="' . $value . '" data-wwx-digits="' . $digits . '">'
    . number_format($value, $digits, ',', '.') . '</span>';

// ---------- 3. Build the content ----------
// Picture: replace it with your own, e.g. '/user/waschmaschine.png' (one picture is enough, 'off' grays it out)
$picture = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 72 90'%3E%3Crect x='2' y='2' width='68' height='86' rx='6' fill='%23f2f3f5' stroke='%23c9ccd1' stroke-width='2'/%3E%3Crect x='3' y='3' width='66' height='15' rx='5' fill='%23e3e5e9'/%3E%3Ccircle cx='13' cy='10' r='3' fill='%239aa0a8'/%3E%3Crect x='34' y='7' width='28' height='6' rx='2' fill='%232c3e50'/%3E%3Ccircle cx='36' cy='52' r='24' fill='%23cfd3d9'/%3E%3Ccircle cx='36' cy='52' r='18' fill='%232f4a66'/%3E%3Cpath d='M22 56c6 6 22 6 28 0' fill='none' stroke='%237fb3e0' stroke-width='3'/%3E%3C/svg%3E";

$html = '<div class="wwx-device' . ($off ? ' off' : '') . '"><img alt="" src="' . $picture . '"><div>';

// Form rows: state, program (opens an object), control and PV start as selections
$html .= '<div class="wwx-form">'
    . '<div><span>Status</span><span class="wwx-badge ' . $color . '">' . $label . '</span></div>'
    . '<div><span>Programm</span><span class="wwx-btn" data-open="program">' . htmlspecialchars((string) $show['program']) . '</span></div>'
    . '<div><span>Steuerung</span><div class="wwx-pick">';
foreach (['Start', 'Stop', 'Pause', 'Weiter'] as $index => $text) {
    $html .= '<span class="wwx-btn accent' . (($state['cmd'] === $index) ? '' : ' tint') . '" data-refresh="device" data-args="cmd=' . $index . '">' . $text . '</span>';
}
$html .= '</div></div><div><span>PV-Start</span><div class="wwx-pick">';
foreach (['Aus', 'An'] as $index => $text) {
    $html .= '<span class="wwx-btn accent' . (($state['pv'] === $index) ? '' : ' tint') . '" data-refresh="device" data-args="pv=' . $index . '">' . $text . '</span>';
}
$html .= '</div></div></div>';

// Progress: fill via --wwx-progress-value, gray when off
$html .= '<div class="wwx-progress' . ($off ? ' off' : '') . '" style="--wwx-progress-value: ' . (int) $show['progress'] . '%">'
    . '<span>' . (int) $show['remaining'] . ' min Restzeit</span><b>' . (int) $show['progress'] . ' %</b></div>';

// Key figures below
$html .= '<div class="wwx-kpi" style="--wwx-kpi-min: 80px">'
    . '<div><span class="wwx-kpi-label">Leistung</span><b>' . $number((float) $show['power'], 0) . '<small> W</small></b></div>'
    . '<div><span class="wwx-kpi-label">Energie</span><b>' . $number((float) $show['energy'], 2) . '<small> kWh</small></b></div>'
    . '</div>';

$html .= '</div></div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// Refresh: so that the tile shows changes by itself, add an event "on change" per variable to this script, or a timer
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
