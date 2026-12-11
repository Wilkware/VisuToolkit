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
8. [Testen](#user-content-8-testen)
9. [Checkliste](#user-content-9-checkliste)

### 1. So funktioniert die Kachel

* Die Kachel lädt einmal. Danach **tauscht sie bei jeder Änderung nur den Inhalt aus**, die Seite selbst bleibt bestehen.
* Ein `<script>`, das schon im vorherigen Inhalt stand (gleicher Text), läuft **nicht erneut**. Ein geänderter Skripttext läuft im selben Dokument noch einmal (siehe [Eigenes JavaScript](#user-content-4-eigenes-javascript)).
* Ändert sich der `<head>` eines vollständigen Dokuments, **lädt die Kachel komplett neu** (kurzes Flackern). Reiner Inhalt hat keinen Kopf und wird immer nur ausgetauscht.
* Die Kachel sendet nur, wenn sich der Inhalt **wirklich ändert**: bei _Bestehende HTML-Variable_ nur bei geändertem Wert, bei `WWXVT_SetContent` nur bei anderem Text als zuletzt. Das Skript muss das also nicht selbst prüfen; bei einer HTML-Variable spart ein eigener Vergleich nur das Schreiben der Variable.
* Während ein Stepper oder Schieberegler bedient wird (bis 1,5 s nach dem letzten Klick) oder ein Klick noch auf Antwort wartet, hält die Kachel neuen Inhalt kurz zurück und zeigt danach den neuesten.
* `wwx.js`/`wwx.css` kommen von der Zentrale. Eine eigene Einbindung im Inhalt wird herausgefiltert und darf daher stehen bleiben, z. B. wenn dieselbe Variable auch noch als HTML-Box/Webinhalt angezeigt wird.

### 2. HTML aufbauen

* **Reiner Inhalt statt vollständigem Dokument:** kein `<!DOCTYPE>`, `<html>`, `<head>`, `<body>`. Styles und Skripte einfach vor bzw. nach den Inhalt schreiben. Vollständige Dokumente funktionieren, reiner Inhalt ist aber kürzer, eindeutig und löst nie ein Neuladen aus.
* Altbestand wie `<style>…</style><body>…</body>` (ohne `<head>`) funktioniert ebenfalls: Styles und Skripte vor `<body>` werden mit dem Inhalt ausgetauscht.
* Eigenes CSS und JS immer mit **Präfix** (`.mb-…`, `.sb-…`), damit sich Kacheln und `wwx.css` nicht in die Quere kommen.
* Farben über die Theme- und Palettenvariablen (`--content-color`, `--card-color`, `--accent-color`, `--wwx-yellow` …), keine festen Grautöne. Hell **und** dunkel prüfen.
* Wiederkehrendes (Tabellen, Badges, Knöpfe, Filter, Fußzeile, relative Zeiten) aus `wwx.css`/`wwx.js` nehmen, nicht nachbauen.

### 3. Größe und Layout

* Die Ränder der Kachel liegen als `padding` auf `<html>`. **`height: 100%` ist die sichtbare Höhe.**
* **Kein `100vh`/`100vw`** für die Kachelgröße – das ist die Größe inklusive Rand, der Inhalt wird zu hoch und scrollt.
* Soll ein Element die ganze Kachel füllen: `html, body { height: 100%; }` und darunter ein Container mit `height: 100%` (Flex/Grid).
* **Absolut positionierte Elemente** brauchen einen positionierten Wrapper (`position: relative`), sonst beziehen sie sich auf die ganze Seite. Braucht der Wrapper die volle Höhe: `html, body { height: 100%; }` und am Wrapper `height: 100%`. Nur wenn das nicht geht: `height: calc(100vh - var(--margin-top, 0px) - var(--margin-bottom, 0px))`.
* Quadratische Grafiken (Canvas, SVG) besser per `ResizeObserver` auf den Container zeichnen als mit `min(100vw, 100vh)`.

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
* Fehler mit eigener Meldung: `throw new Exception('…')` → Tooltip am Knopf.
* Destruktives (Zurücksetzen, Löschen) per zweitem Tippen oder Rückfrage absichern.
* Sperrzeit (Standard 30 s): gilt nur für Klicks **ohne** Argumente, also typischerweise den Aktualisieren-Knopf ↻. Für teure Aktualisierungen (Abruf aus dem Internet) einige Sekunden lassen, sonst 0. Aktionen mit Argumenten werden nie gesperrt.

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

### 8. Testen

* **Klick ohne Visualisierung:** `IPS_RequestAction(<Kachel>, 'Click', json_encode(['id' => 'test', 'key' => 'schluessel', 'args' => 'name=wert']));` und im Debug der Instanz `ProcessClick` bzw. die Ausgabe des Zielskripts ansehen. Den Zustand danach wiederherstellen.
* **Neu zeichnen** ohne Seiteneffekte: einen eigenen Zweig im Skript vorsehen (z. B. Installation, die nur den aktuellen Zustand zeichnet).
* **JS lokal** im Browser (z. B. Playwright) mit der Austauschlogik aus `tile.js` testen: Inhalt zweimal austauschen, dann klicken. Storage braucht eine http-Herkunft (lokaler Webserver), Anfragen nach außen und `wwx.send` mocken, Seite mit `<meta charset="utf-8">`.
* Nach jeder Umstellung das Meldungsfenster/Log auf Fehler und Warnungen prüfen.

### 9. Checkliste

- [ ] Reiner Inhalt, kein `<body>`, kein `100vh`
- [ ] Eigenes CSS/JS mit Präfix, JS gekapselt
- [ ] Klicks per Delegation, Zustand per `MutationObserver`
- [ ] Skripttext konstant, wechselnde Daten in `data-…`-Attributen
- [ ] Aktionen über `data-refresh`, Schlüssel im Formular, Werte im Skript geprüft
- [ ] Kein Webhook nur zum Auslösen
- [ ] Kachel an der Stelle des Links, Verweise angepasst, Größe neu gesetzt
- [ ] Hell/dunkel geprüft, Log sauber
