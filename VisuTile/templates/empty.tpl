<?php

declare(strict_types=1);

// Visu Tile - template "Empty": only the structure, fill in your own content.
//
// How the content script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: none

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// ---------- 1. Clicks ----------
// In the HTML: data-refresh="mykey" data-args="name=value" on a button or badge
// In the tile:  the same key, parameter and allowed values in the list "Keys"
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'mykey':
            // RequestAction(12345, ($args['name'] ?? '') === '1');
            break;
    }
}

// ---------- 2. Read values ----------
// $temperature = GetValueFormatted(12345);

// ---------- 3. Build the content ----------
// Placeholder until there is own content, e.g. a key figure:
// $html = '<div class="wwx-kpi"><div><span class="wwx-kpi-label">Temperatur</span><b>' . $temperature . '</b></div></div>';
$html = '<div class="wwx-note">Noch kein Inhalt – im Skript „' . htmlspecialchars(IPS_GetName($_IPS['SELF'])) . '“ (#' . $_IPS['SELF'] . ') einbauen.</div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// 1. Values:  read them in section 2 and build the content with them instead of the placeholder
// 2. Refresh: add an event "on change" per variable to this script, or a timer
// 3. More:    add building blocks (buttons, sliders, lists, footer ...) from the design guide
//
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
