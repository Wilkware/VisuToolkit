# 🧭 Best Practice: HTML-Inhalte für die Visu Kachel

Erfahrungen aus der Umstellung von rund 60 HTML-Variablen (Tabellen, Listen, Wetter, Rechner, Spiele, Diagramme) auf _Visu Tile_. Gilt für beide Quellen, _Skript_ (`WWXVT_SetContent`) und _Bestehende HTML-Variable_.

## Inhaltsverzeichnis

1. [So funktioniert die Kachel](#user-content-1-so-funktioniert-die-kachel)
2. [HTML aufbauen](#user-content-2-html-aufbauen)
3. [Größe und Layout](#user-content-3-größe-und-layout)
4. [Eigenes JavaScript](#user-content-4-eigenes-javascript)
5. [Bedienung aus der Kachel](#user-content-5-bedienung-aus-der-kachel)
6. [Webhooks](#user-content-6-webhooks)
7. [Bestehende HTML-Variablen umstellen](#user-content-7-bestehende-html-variablen-umstellen)
8. [Kachel per Skript oder KI-Agent anlegen](#user-content-8-kachel-per-skript-oder-ki-agent-anlegen)
9. [Testen](#user-content-9-testen)
10. [Checkliste](#user-content-10-checkliste)

### 1. So funktioniert die Kachel

* Die Kachel lädt einmal. Danach **tauscht sie bei jeder Änderung nur den Inhalt aus**, die Seite selbst bleibt bestehen.
* Ein `<script>`, das schon im vorherigen Inhalt stand (gleicher Text), läuft **nicht erneut**. Ein geänderter Skripttext läuft im selben Dokument noch einmal (siehe [Eigenes JavaScript](#user-content-4-eigenes-javascript)).
* Ändert sich der `<head>` eines vollständigen Dokuments, **lädt die Kachel komplett neu** (kurzes Flackern). Reiner Inhalt hat keinen Kopf und wird immer nur ausgetauscht.
* Die Kachel sendet nur, wenn sich der Inhalt **wirklich ändert**: bei _Bestehende HTML-Variable_ nur bei geändertem Wert, bei `WWXVT_SetContent` nur bei anderem Text als zuletzt. Das Skript muss das also nicht selbst prüfen; bei einer HTML-Variable spart ein eigener Vergleich nur das Schreiben der Variable.
* Während ein Schieberegler gezogen wird (vom Berühren bis zum Loslassen), ein Stepper oder Schieberegler bedient wird (bis 1,5 s nach dem letzten Klick) oder ein Klick noch auf Antwort wartet, hält die Kachel neuen Inhalt kurz zurück und zeigt danach den neuesten.
* `wwx.js`/`wwx.css` kommen von der Zentrale. Eine eigene Einbindung im Inhalt wird herausgefiltert und darf daher stehen bleiben, z. B. wenn dieselbe Variable auch noch als HTML-Box/Webinhalt angezeigt wird.

### 2. HTML aufbauen

* **Reiner Inhalt statt vollständigem Dokument:** kein `<!DOCTYPE>`, `<html>`, `<head>`, `<body>`. Styles und Skripte einfach vor bzw. nach den Inhalt schreiben. Vollständige Dokumente funktionieren, reiner Inhalt ist aber kürzer, eindeutig und löst nie ein Neuladen aus.
* Altbestand wie `<style>…</style><body>…</body>` (ohne `<head>`) funktioniert ebenfalls: Styles und Skripte vor `<body>` werden mit dem Inhalt ausgetauscht.
* **Sprache:** Die Kachel übernimmt die Sprache von Symcon für Zahlen und Zeiten, ein eigenes `<html lang="…">` im Inhalt (vollständiges Dokument) hat Vorrang.
* Eigenes CSS und JS immer mit **Präfix** (`.mb-…`, `.sb-…`), damit sich Kacheln und `wwx.css` nicht in die Quere kommen.
* Farben über die Theme- und Palettenvariablen (`--content-color`, `--card-color`, `--accent-color`, `--wwx-yellow` …), keine festen Grautöne. Hell **und** dunkel prüfen.
* Wiederkehrendes (Tabellen, Badges, Knöpfe, Filter, Fußzeile, relative Zeiten) aus `wwx.css`/`wwx.js` nehmen, nicht nachbauen.

**Bausteine im Überblick.** Aufbau, Varianten und Beispiele stehen im [Design-Leitfaden](https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md) von WwxTileVisu. Live ausprobieren lassen sie sich auf der Demoseite `examples/demo.html`, ohne Symcon und mit Umschaltern für Hell/Dunkel, Akzentfarbe, Kontrast und Sprache: [Repository als ZIP laden](https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip), entpacken und die Datei lokal im Browser öffnen. Auf GitHub angeklickt zeigt sie nur den Quelltext, einzeln heruntergeladen fehlt ihr `wwx.js`.

Baustein | Wofür
-------- | -----
`wwx-bar` | Leiste oben: Titel, Filter, Suche, Knöpfe
`wwx-btn` | Knopf, Schalter (`accent`/`accent tint`), Reiter, Schnellauswahl
`wwx-badge` | Zustand oder Filter, `wwx-pick` für eine Auswahlgruppe, `wwx-toggle` für an/aus
`wwx-search` | Suchfeld, mit `data-filter` als Browser-Filter
`wwx-step` | Stepper − Wert +
`wwx-slide` | Schieberegler
`table.wwx.tiles` | Tabelle oder Liste mit Zeilen als Kacheln, breite Tabellen in `wwx-scroll`
`wwx-kpi` | Kennzahlen mit Symbol, Wert und Unterzeile, auch als Kopf je Gerät
`wwx-range`, `wwx-progress` | Balken mit Sollbereich, Fortschritt
`wwx-spark`, `wwx-timeline` | Verlaufskurve, Zeitachse
`wwx-device` | Gerätebild
`wwx-state`, `wwx-note` | Leer-Zustand für Status-Kacheln und Listen
`wwx-foot` | Fußzeile mit Stand und Aktualisieren-Knopf (`wwx-refresh`)
`wwx-sub`, `wwx-time`, `wwx-dim`, `wwx-alert` | Unterzeile, Zeitangabe, Vergangenes, Hervorhebung in Fehlerfarbe
`data-wwx-ago`, `data-wwx-until`, `data-wwx-since` | relative Zeiten, `wwx.js` hält sie aktuell
`data-refresh`, `data-open` | Aktion an das Zielskript, Objekt öffnen

### 3. Größe und Layout

* Die Ränder der Kachel liegen als `padding` auf `<html>`. **`height: 100%` ist die sichtbare Höhe.**
* **Kein `100vh`/`100vw`** für die Kachelgröße – das ist die Größe inklusive Rand, der Inhalt wird zu hoch und scrollt.
* Soll ein Element die ganze Kachel füllen: `html, body { height: 100%; }` und darunter ein Container mit `height: 100%` (Flex/Grid).
* **Absolut positionierte Elemente** brauchen einen positionierten Wrapper (`position: relative`), sonst beziehen sie sich auf die ganze Seite. Braucht der Wrapper die volle Höhe: `html, body { height: 100%; }` und am Wrapper `height: 100%`. Nur wenn das nicht geht: `height: calc(100vh - var(--margin-top, 0px) - var(--margin-bottom, 0px))`.
* Quadratische Grafiken (Canvas, SVG) besser per `ResizeObserver` auf den Container zeichnen als mit `min(100vw, 100vh)`.
* **Ränder abschalten:** Die Ränder kommen von Symcon. Soll der Inhalt bis an den Rand gehen (z. B. eine SVG-Grafik), im Inhalt `<style>:root { --wwx-body-margin: 0; }</style>` setzen. Die Werte gehen wie bei `padding` (oben, rechts, unten, links), immer mit Einheit (`25px`, nicht `25`). Nur eine Seite ändern, die anderen von Symcon übernehmen: `--wwx-body-margin: 25px var(--margin-side) var(--margin-bottom);` (nur oben 25px) bzw. `var(--margin-top) var(--margin-side) var(--margin-bottom) 0` (nur links 0). `--margin-top` usw. selbst zu überschreiben wirkt nicht.
* **Inline-SVG** ist ein Inline-Element und sitzt auf der Grundlinie, darunter bleiben ein paar Pixel frei. Das reicht für einen Scrollbalken. Darum `svg { display: block; }` setzen, für eine füllende Grafik zusätzlich `width: 100%; height: 100%;` mit `viewBox` statt fester Pixelgrößen.

### 4. Eigenes JavaScript

Weil nur der Inhalt getauscht wird, gelten drei Regeln:

**a) Keine globalen Deklarationen.** `const`/`let` auf oberster Ebene brechen beim zweiten Lauf mit „Identifier … has already been declared“ ab. Alles in eine Funktion kapseln:

```html
<script>
(function () {
    const data = {…};
    …
})();
</script>
```

**b) Ereignisse per Delegation.** Handler nicht an Elemente hängen (die nach dem Austausch nicht mehr existieren), sondern einmal an `document`:

```js
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.xy-btn');
    if (!btn) return;
    …
});
```

Bleibt das Skript gleich, läuft es nach dem Austausch nicht erneut – die Delegation greift trotzdem für den neuen Inhalt.

**Achtung:** Ändert sich der Skripttext (z. B. weil PHP Werte direkt ins Skript schreibt), läuft es erneut und hängt einen **zweiten** Handler an `document` – jeder Klick zählt dann doppelt. Deshalb:

* Skripttext konstant halten, wechselnde Daten ins HTML (`data-…`-Attribute) statt ins Skript schreiben.
* Oder einmalige Teile absichern: `if (window.xyReady) return; window.xyReady = true;` am Anfang der gekapselten Funktion.

**c) Zustand nach dem Austausch wiederherstellen** (gewählter Reiter, Eingaben, Rechenstand) mit einer `apply()`-Funktion und einem `MutationObserver`:

```js
function apply() { /* Zustand aus sessionStorage/localStorage auf den aktuellen Inhalt anwenden */ }
new MutationObserver(apply).observe(document.body, { childList: true });
apply();
```

Für umfangreicheres JS mit Timern (Polling, Animation) ein **Init-Wrapper**, der je Inhalt genau einmal startet:

```js
function init() {
    const root = document.querySelector('.xy');
    if (!root || root.dataset.init) return;
    root.dataset.init = '1';
    // … Timer, Listener; in Timern mit root.isConnected prüfen, ob der Inhalt noch da ist
}
new MutationObserver(init).observe(document.body, { childList: true });
init();
```

* `sessionStorage`/`localStorage` gelten je Gerät und Browser und können leer sein – immer mit Vorgabe arbeiten und in `try/catch` lesen/schreiben.
* Alle drei Muster funktionieren auch weiter in HTML-Box/Webinhalt.

### 5. Bedienung aus der Kachel

* Bedienelemente bekommen `data-refresh="schluessel"` (optional `data-args="name=wert"`). Aus eigenem JS: `wwx.send('schluessel', 'name=wert')`.
* Schlüssel, Parameter und erlaubte Werte stehen im Formular der Kachel. Das Zielskript prüft die Werte trotzdem noch einmal.
* Das Zielskript erhält `$_IPS['KEY']` und `$_IPS['ARGS']`, ändert, was zu ändern ist, und **zeichnet den Inhalt neu**. Das Ergebnis kommt mit dem neuen Inhalt in die Kachel.
* Bedienelemente nur ausgeben, wenn die Aktion gerade Sinn ergibt (z. B. „Zurücksetzen“ nur bei gesetztem Zustand).
* Fehler mit eigener Meldung: `throw new Exception('…')` → Fehlerfarbe und Tooltip am Knopf, auf Touch-Geräten (iPhone, Tablet) zeigt wwx.js die Meldung zusätzlich einige Sekunden als Hinweis am Element. Eine eigene Anzeige ist dafür nicht nötig. Für Fehler ohne Klick (z. B. Gerät nicht erreichbar beim Neuzeichnen) eine Zeile mit `wwx-alert` im Inhalt zeigen.
* Ein Parameter in `data-args`, der für den Schlüssel nicht im Formular steht (auch ein Tippfehler wie `filtr=1`), weist den Klick mit „Unbekannter Parameter“ ab.
* Destruktives (Zurücksetzen, Löschen) per zweitem Tippen oder Rückfrage absichern.
* „Inhalt aktualisieren höchstens alle … Sekunden“ (Standard 30): gilt nur für Klicks **ohne** Argumente, also typischerweise den Aktualisieren-Knopf ↻. Für teure Aktualisierungen (Abruf aus dem Internet) einige Sekunden lassen, sonst 0. Ein Klick dazwischen zeigt „Gerade erst aktualisiert“. Aktionen mit Argumenten werden nie gesperrt.

### 6. Webhooks

* **Kein eigener Webhook nur zum Auslösen** von Aktionen – das erledigt die Kachel über die Visualisierung, abgesichert über deren Passwort. Bestehende Webhooks dieser Art auf `data-refresh` umstellen und danach löschen.
* Ein Webhook bleibt sinnvoll, wenn er **Daten an das JS liefert** (große Listen per `fetch`, Bilder, Zeitfenster zum Blättern). Dann bleibt die Variable (vorerst) eine HTML-Variable mit eigenem Webhook.

### 7. Bestehende HTML-Variablen umstellen

* Die Kachel (Quelle _Bestehende HTML-Variable_) **an die Stelle des bisherigen Links** setzen und Name, Position, Icon sowie „Titel/Pfeile ausblenden“ übernehmen, danach den Link löschen.
* **Verweise auf die Link-ID** anpassen: Infoleiste/Favoriten der Visualisierung, Benachrichtigungen und Meldungen mit „öffnen“, Skripte, die die ID fest enthalten. Weitere Links auf dieselbe Variable auf die Kachel umbiegen.
* Die **Größe der Kachel** in der Visualisierung hängt an der Objekt-ID und muss neu gesetzt werden.
* Variablen, die nirgends in der Visualisierung auftauchen, brauchen keine Kachel.
* Reine Diagramme (z. B. Chart.js in einem gekapselten Skript) laufen unverändert in der Kachel, gewinnen aber nur etwas, wenn sie Theme-Farben nutzen.
* Vorher den Skriptstand und den HTML-Wert sichern.

### 8. Kachel per Skript oder KI-Agent anlegen

* **Anlegen und verbinden:** Eine Kachel aus `IPS_CreateInstance` hängt an keiner Zentrale und steht auf Status 202. Danach die Zentrale verbinden (in der Konsole: „Gateway ändern“):

```php
$tile = IPS_CreateInstance('{B02D15AE-DF33-D662-B2D5-4B4C80914ACB}'); // Visu Tile
IPS_SetParent($tile, $categoryId);
IPS_ConnectInstance($tile, $coreId); // Instanz Visu Core
IPS_ApplyChanges($tile);
```

* **Startpunkt:** „Skript aus Vorlage anlegen“ im Aktionsbereich. _Leer_ gibt nur den Aufbau vor (Klicks, Werte lesen, Inhalt bauen, senden); _Liste_, _Bedienung_, _Kennzahlen_ und _Gerät_ bringen fertige Bausteine samt Schlüsseln mit. Oben im Skript die IDs der eigenen Variablen eintragen, mit 0 läuft die Vorlage im Demo-Modus.
* **Bausteine** aus der Übersicht in [HTML aufbauen](#user-content-2-html-aufbauen) bzw. dem Design-Leitfaden nehmen, nicht aus den Kommentaren in `wwx.css`/`wwx.js` zusammensuchen.
* **Schlüssel zuerst eintragen:** Jeder Schlüssel aus `data-refresh` und jeder Parameter aus `data-args` muss in der Schlüssel-Liste stehen, sonst weist die Kachel den Klick ab.
* **Fehlersuche** über den Debug der Instanz: `ProcessClick` zeigt Schlüssel, Argumente und Antwort, Klicks lassen sich ohne Visualisierung auslösen (siehe [Testen](#user-content-9-testen)).
* **Fehler sichtbar machen:** Meldungen aus Exceptions erscheinen als Tooltip, auf Touch-Geräten automatisch als Hinweis am Element. Kein eigenes `wwx-alert` dafür bauen (siehe [Bedienung aus der Kachel](#user-content-5-bedienung-aus-der-kachel)).
* **Zahlen** mit Nachkommastellen als `<span data-wwx-number="1950.5" data-wwx-digits="1">1.950,5</span>` ausgeben, wwx.js zeigt sie in der Sprache der Visu.
* **Mehrere Geräte in einer Kachel:** je Gerät ein Kopf mit `wwx-kpi` (Symbol, Name, Zustand), darunter die Bedienzeilen.

### 9. Testen

* **Klick ohne Visualisierung:** `IPS_RequestAction(<Kachel>, 'Click', json_encode(['id' => 'test', 'key' => 'schluessel', 'args' => 'name=wert']));` und im Debug der Instanz `ProcessClick` bzw. die Ausgabe des Zielskripts ansehen. Den Zustand danach wiederherstellen.
* **Neu zeichnen** ohne Seiteneffekte: einen eigenen Zweig im Skript vorsehen (z. B. Installation, die nur den aktuellen Zustand zeichnet).
* **JS lokal** im Browser (z. B. Playwright) mit der Austauschlogik aus `tile.js` testen: Inhalt zweimal austauschen, dann klicken. Storage braucht eine http-Herkunft (lokaler Webserver), Anfragen nach außen und `wwx.send` mocken, Seite mit `<meta charset="utf-8">`.
* Nach jeder Umstellung das Meldungsfenster/Log auf Fehler und Warnungen prüfen.

### 10. Checkliste

- [ ] Kachel mit einer Zentrale verbunden (nicht Status 202)
- [ ] Reiner Inhalt, kein `<body>`, kein `100vh`
- [ ] Grafiken ohne Scrollbalken: SVG mit `display: block`, Ränder bei Bedarf per `--wwx-body-margin` abgeschaltet
- [ ] Eigenes CSS/JS mit Präfix, JS gekapselt
- [ ] Klicks per Delegation, Zustand per `MutationObserver`
- [ ] Skripttext konstant, wechselnde Daten in `data-…`-Attributen
- [ ] Aktionen über `data-refresh`, Schlüssel und Parameter im Formular, Werte im Skript geprüft
- [ ] Kein Webhook nur zum Auslösen
- [ ] Kachel an der Stelle des Links, Verweise angepasst, Größe neu gesetzt
- [ ] Hell/dunkel geprüft, Log sauber
