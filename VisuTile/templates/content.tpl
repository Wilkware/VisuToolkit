<?php

declare(strict_types=1);

// Content script of a Visu Tile, created from the template.
// - Builds the content of the tile and sends it to the tile via IPS_RequestAction (only changes reach the tile).
// - Clicks in the tile start this script with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys"), here: "refresh" without parameter.
// - Runs per timer or event as usual; without a click $_IPS['KEY'] is not set.

$tile = IPS_GetParent($_IPS['SELF']);

// Click from the tile
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'refresh':
            // nothing to do, the content is rebuilt below
            break;
    }
}

// Content of the tile (classes of WwxTileVisu, see https://github.com/Wilkware/WwxTileVisu)
$start = IPS_GetKernelStartTime();
$html = '<div class="wwx-kpi">'
    . '<div><span class="wwx-kpi-label">Symcon</span><b>' . htmlspecialchars(IPS_GetKernelVersion()) . '</b><i>' . htmlspecialchars(IPS_GetKernelPlatform()) . '</i></div>'
    . '<div><span class="wwx-kpi-label">Laufzeit</span><b><span data-wwx-since="' . $start . '">' . date('d.m. H:i', $start) . '</span></b><i>seit ' . date('d.m.Y H:i', $start) . '</i></div>'
    . '</div>'
    . '<div class="wwx-foot"><span class="wwx-time">Stand ' . date('d.m. H:i:s') . ' Uhr</span>'
    . '<button type="button" class="wwx-refresh" data-refresh="refresh" title="Aktualisieren"></button></div>';

IPS_RequestAction($tile, 'Content', $html);
