<?php

declare(strict_types=1);

// Visu Tile - template "List": messages with browser filter, search, counter, empty state and footer.
//
// How the tile script works:
// - It builds the content of the tile and sends it with WWXVT_SetContent (only changes reach the tile).
// - Clicks in the tile start it with $_IPS['KEY'] and $_IPS['ARGS'] (JSON of the checked arguments).
//   Every key must be entered in the tile instance (list "Keys", section "Clicks").
// - It also runs per timer or event as usual; without a click $_IPS['KEY'] is not set.
//
// Keys of this template: refresh
//
// Filter, search and counter run in the browser (wwx.js), they need no key and no click on the server.

// The script lies below the tile (otherwise enter the ID of the tile here)
$tile = IPS_GetParent($_IPS['SELF']);

// ---------- 1. Clicks ----------
if (isset($_IPS['KEY'])) {
    $args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
    switch ($_IPS['KEY']) {
        case 'refresh':
            // nothing to do, the list is read again below
            break;
    }
}

// ---------- 2. Read values ----------
// Sample entries: replace them with your own data (log, notifications, calendar ...).
// type: error, warning or info (filter value), time: unix timestamp
$entries = [
    ['type' => 'error', 'title' => 'Heizungspumpe', 'sub' => 'Seit 30 Minuten keine Antwort', 'time' => time() - 12 * 60],
    ['type' => 'warning', 'title' => 'Fenster Bad offen', 'sub' => 'Außen 3 °C', 'time' => time() - 47 * 60],
    ['type' => 'warning', 'title' => 'Batterie Rauchmelder Flur', 'sub' => '', 'time' => time() - 5 * 3600],
    ['type' => 'info', 'title' => 'Abfuhr morgen', 'sub' => 'Papier', 'time' => time() - 25 * 3600],
];

// ---------- 3. Build the content ----------
$types = [
    'error'   => ['label' => 'Fehler', 'role' => 'is-error', 'color' => 'red', 'none' => 'Keine Fehler'],
    'warning' => ['label' => 'Warnung', 'role' => 'is-warning', 'color' => 'yellow', 'none' => 'Keine Warnungen'],
    'info'    => ['label' => 'Info', 'role' => 'is-info', 'color' => 'blue', 'none' => 'Keine Infos'],
];
$count = array_count_values(array_column($entries, 'type'));

// Bar: search field and filter badges, all with the same filter name (here "msg")
$html = '<div class="wwx-bar">'
    . '<input class="wwx-search" type="search" data-filter="msg" placeholder="Suchen …">'
    . '<div class="wwx-pick" data-filter="msg">'
    . '<span class="wwx-badge is-all" data-v="">Alle ' . count($entries) . '</span>';
foreach ($types as $type => $info) {
    $html .= '<span class="wwx-badge ' . $info['role'] . ' tint" data-v="' . $type . '" data-none="' . $info['none'] . '">'
        . $info['label'] . ' ' . ($count[$type] ?? 0) . '</span>';
}
$html .= '</div></div>';

// List: one row per entry, data-f = filter value, the relative time is kept up to date by wwx.js
$html .= '<table class="wwx tiles" data-filter-list="msg">'
    . '<thead><tr><th class="fit">Typ</th><th>Meldung</th><th class="fit">Wann</th></tr></thead><tbody>';
foreach ($entries as $entry) {
    $info = $types[$entry['type']];
    $html .= '<tr data-f="' . $entry['type'] . '">'
        . '<td><span class="wwx-badge ' . $info['color'] . ' fixed">' . $info['label'] . '</span></td>'
        . '<td>' . htmlspecialchars($entry['title'])
        . (($entry['sub'] !== '') ? '<div class="wwx-sub">' . htmlspecialchars($entry['sub']) . '</div>' : '') . '</td>'
        . '<td class="wwx-nowrap"><span data-wwx-ago="' . $entry['time'] . '">' . date('d.m. H:i', $entry['time']) . '</span></td>'
        . '</tr>';
}
$html .= '</tbody></table>';

// Empty state (shown when the filter leaves no row) and footer with counter and refresh button
$html .= '<div class="wwx-note wwx-hide" data-filter-none="msg">Keine Meldungen</div>'
    . '<div class="wwx-foot">'
    . '<span class="wwx-time"><span data-filter-count="msg" data-unit="Meldungen"></span> · Stand ' . date('H:i') . ' Uhr</span>'
    . '<button type="button" class="wwx-refresh" data-refresh="refresh" title="Aktualisieren"></button>'
    . '</div>';

// ---------- 4. Send it to the tile ----------
WWXVT_SetContent($tile, $html);

// ---------- Next steps ----------
// Refresh: so that the tile stays up to date by itself, add a timer to this script (or an event "on change" per variable)
// Building blocks with examples (chapter 4): https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md
// All building blocks to try out:            https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip
//                                            (unpack and open examples/demo.html in the browser)
// Clicks and settings of the tile:           https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/README.md
// Tips on structure and own JavaScript:      https://github.com/Wilkware/VisuToolkit/blob/main/VisuTile/BEST-PRACTICE.md
