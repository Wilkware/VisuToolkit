<?php

declare(strict_types=1);

// Visu Tile - template "Controls": selection, switch, stepper and slider that switch your variables.
//
// How the tile script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: control (mode, power, pre, level)
//
// Enter the IDs of your variables below. With 0 the template runs in demo mode: the tile only shows the
// clicked value and switches nothing; after a redraw without a click the other controls show their defaults.

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// Variables of the controls (0 = demo mode) and their defaults in demo mode
$variables = [
    'mode'  => ['id' => 0, 'default' => 0],    // integer: 0 = Auto, 1 = Comfort, 2 = Eco
    'power' => ['id' => 0, 'default' => 1],    // boolean: on/off
    'pre'   => ['id' => 0, 'default' => 5],    // integer: lead time in minutes, -1 = off
    'level' => ['id' => 0, 'default' => 40],   // integer: 0 to 100 %
];

// ---------- 1. Clicks ----------
// Each control sends one parameter of the key "control"; the tile has checked it against the list "Keys".
$clicked = [];
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'control':
            foreach ($args as $name => $value) {
                if (!isset($variables[$name])) {
                    continue;
                }
                $value = ($name === 'power') ? ($value === '1') : (int) $value;
                if (($variables[$name]['id'] > 0) && !RequestAction($variables[$name]['id'], $value)) {
                    continue; // not switched: show the value of the variable
                }
                $clicked[$name] = $value;
            }
            break;
    }
}

// ---------- 2. Read values ----------
// A clicked value counts at once, the device may need a moment to report it
$value = [];
foreach ($variables as $name => $variable) {
    $value[$name] = $clicked[$name] ?? (($variable['id'] > 0) ? GetValue($variable['id']) : $variable['default']);
}

// ---------- 3. Build the content ----------
$html = '<div class="wwx-form">';

// Selection: one button per value inside wwx-pick, the selected one is accent, the others accent tint
$html .= '<div><span>Modus</span><div class="wwx-pick">';
foreach (['Auto', 'Komfort', 'Eco'] as $index => $label) {
    $html .= '<span class="wwx-btn accent' . (($value['mode'] === $index) ? '' : ' tint') . '" data-refresh="control" data-args="mode=' . $index . '">' . $label . '</span>';
}
$html .= '</div></div>';

// Switch: wwx-toggle flips at once in the browser, data-args sends the new state
$on = (bool) $value['power'];
$html .= '<div><span>Betrieb</span>'
    . '<span class="wwx-btn accent wwx-toggle' . ($on ? '' : ' tint') . '" data-refresh="control" data-args="power=' . ($on ? '0' : '1') . '">' . ($on ? 'An' : 'Aus') . '</span></div>';

// Stepper: − value +, sends data-name=value 0.8 s after the last click; a click on the value toggles off/on
$steps = [-1 => 'Aus', 0 => 'Start', 5 => '5 min', 10 => '10 min', 15 => '15 min', 30 => '30 min'];
$pre = array_key_exists($value['pre'], $steps) ? $value['pre'] : 5;
$html .= '<div><span>Vorlauf</span>'
    . '<span class="wwx-step" data-refresh="control" data-name="pre" data-values="' . implode(',', array_keys($steps)) . '"'
    . " data-labels='" . json_encode(array_values($steps), JSON_UNESCAPED_UNICODE) . "' data-value=\"" . $pre . '" data-off="-1" data-on="5">'
    . '<span class="wwx-btn" data-step="-1">&minus;</span>'
    . '<span class="wwx-btn accent wwx-step-value">' . $steps[$pre] . '</span>'
    . '<span class="wwx-btn" data-step="1">+</span>'
    . '</span></div>';

// Slider: the value follows while dragging and is sent on release (data-name=value)
$html .= '<div><span>Stufe</span><div class="wwx-slide" data-refresh="control" data-name="level" data-unit=" %">'
    . '<span class="wwx-btn" data-step="-1">&minus;</span>'
    . '<input type="range" min="0" max="100" step="10" value="' . (int) $value['level'] . '" aria-label="Stufe">'
    . '<span class="wwx-btn" data-step="1">+</span>'
    . '<b>' . (int) $value['level'] . ' %</b>'
    . '</div></div>';

$html .= '</div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// Refresh: so that the tile shows changes by itself, add an event "on change" per variable to this script, or a timer
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
