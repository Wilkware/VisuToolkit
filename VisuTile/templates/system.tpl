<?php

declare(strict_types=1);

// Visu Tile - template "System": system info (Symcon version, uptime) with refresh button.
//
// How the tile script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: refresh

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// ---------- 1. Clicks ----------
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'refresh':
            // nothing to do, the content is rebuilt below
            break;
    }
}

// ---------- 2. Read values ----------
$version = IPS_GetKernelVersion();
$platform = IPS_GetKernelPlatform();
$start = IPS_GetKernelStartTime();

// ---------- 3. Build the content ----------
$html = '<div class="wwx-kpi">'
    . '<div><span class="wwx-kpi-label">Symcon</span><b>' . htmlspecialchars($version) . '</b><i>' . htmlspecialchars($platform) . '</i></div>'
    . '<div><span class="wwx-kpi-label">Laufzeit</span><b><span data-wwx-since="' . $start . '">' . date('d.m. H:i', $start) . '</span></b><i>seit ' . date('d.m.Y H:i', $start) . '</i></div>'
    . '</div>'
    . '<div class="wwx-foot"><span class="wwx-time">Stand ' . date('d.m. H:i:s') . ' Uhr</span>'
    . '<button type="button" class="wwx-refresh" data-refresh="refresh" title="Aktualisieren"></button></div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// Refresh: so that the tile stays up to date by itself, add a timer to this script (or an event "on change" per variable)
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
