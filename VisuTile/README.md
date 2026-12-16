# 🧩 Visu Kachel (Visu Tile)

[![Home](https://img.shields.io/badge/Home-wilkware.de-0b1830.svg?style=flat-square)](https://wilkware.de/module/visutoolkit/)
[![Version](https://img.shields.io/badge/Symcon-PHP--Modul-red.svg?style=flat-square)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Product](https://img.shields.io/badge/Symcon%20Version-9.1-blue.svg?style=flat-square)](https://www.symcon.de/produkt/)
[![Version](https://img.shields.io/badge/Modul%20Version-1.2-orange.svg?style=flat-square)](https://github.com/Wilkware/VisuToolkit)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg?style=flat-square)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Actions](https://img.shields.io/github/actions/workflow/status/wilkware/VisuToolkit/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/Wilkware/VisuToolkit/actions)

Zeigt HTML-Inhalt aus einem Skript oder einer bestehenden Variable als Kachel an, aktualisiert ihn ohne Neuladen und gibt Klicks an ein Skript weiter.

## Inhaltsverzeichnis

1. [Funktionsumfang](#user-content-1-funktionsumfang)
2. [Voraussetzungen](#user-content-2-voraussetzungen)
3. [Installation](#user-content-3-installation)
4. [Einrichtung](#user-content-4-einrichtung)
5. [Statusvariablen](#user-content-5-statusvariablen)
6. [Darstellungen](#user-content-6-darstellungen)
7. [Visualisierung](#user-content-7-visualisierung)
8. [Befehlsreferenz](#user-content-8-befehlsreferenz)
9. [Versionshistorie](#user-content-9-versionshistorie)

### 1. Funktionsumfang

* Zeigt HTML-Inhalt mit [WwxTileVisu](https://github.com/Wilkware/WwxTileVisu) als Modul-Kachel in der Kachel-Visualisierung an, auch im Vollbild. Die Bausteine (Leiste, Knöpfe, Badges, Tabellen, Kennzahlen …) beschreibt der [Design-Leitfaden](https://github.com/Wilkware/WwxTileVisu/blob/main/docs/de/DESIGN.md). Alle Bausteine zum Ausprobieren zeigt die Demoseite `examples/demo.html` von WwxTileVisu: [Repository als ZIP laden](https://github.com/Wilkware/WwxTileVisu/archive/refs/heads/main.zip), entpacken und die Datei lokal im Browser öffnen (auf GitHub angeklickt erscheint nur der Quelltext).
* Ohne Neuladen: Die Kachel lädt einmal, danach kommt bei jeder Änderung nur der neue Inhalt. Filter und relative Zeiten von `wwx.js` werden danach neu angewendet.
* Während der Bedienung (Klick, laufender Knopf, gezogener Schieberegler) hält die Kachel neue Inhalte kurz zurück, damit Zwischenstände erhalten bleiben.
* Quelle ist ein Skript, das den Inhalt per `WWXVT_SetContent` an die Kachel schickt, oder eine bestehende HTML-Variable. Diese darf auch ein vollständiges Dokument wie für die HTML-Box enthalten.
* Klicks (Aktualisieren-Knopf, Aktions-Badges und -Knöpfe mit `data-refresh`, Stepper) laufen über die Visualisierung und sind damit über deren Passwort abgesichert, ein offener Webhook ist nicht nötig. Die Kachel prüft Schlüssel und Werte, begrenzt auf Wunsch, wie oft ↻ das Skript startet, und startet dann ihr Zielskript.
* Objekte öffnen (`data-open`): Ein Klick öffnet eine Variable, Instanz oder Kategorie als maximierte Kachel, z. B. die Auswahlliste einer Variable. Die Zuordnung Schlüssel → Objekt steht im Formular.
* Die Instanz selbst ist die Kachel: Sie wird direkt (oder per Link) in die Visualisierung gehängt.
* Auf Knopfdruck legt die Instanz ein Kachelskript aus einer Vorlage an (Systeminfo, Liste, Bedienung, Kennzahlen, Gerät oder leer), das Inhalt und Klicks in einem Skript behandelt.
* `wwx.js` und `wwx.css` kommen immer von der verbundenen Visu Zentrale, das Kopieren nach `/user` entfällt. Eigene Einbindungen von `wwx.js`/`wwx.css` im Dokument werden ignoriert.
* Bekommt die Zentrale eine neue Version von `wwx.js`/`wwx.css` oder ändern sich ihre Farben, laden offene Kacheln neu.
* Die Farbeinstellungen (Palette, Rollen, Kontrast) kommen von der Zentrale.
* Die Ränder der Kachel übernimmt das Modul von Symcon, relative Pfade (z. B. `./user/bild.png`) funktionieren wie in der HTML-Box.

### 2. Voraussetzungen

* Symcon ab Version 9.1
* Eine Instanz _Visu Core_ (Visu Zentrale), mit der die Kachel verbunden ist

### 3. Installation

* Über den Modul Store das Modul _Visu Tile_ installieren.
* Alternativ über das Modul Control folgende URL hinzufügen.  
`https://github.com/Wilkware/VisuToolkit` oder `git://github.com/Wilkware/VisuToolkit.git`

### 4. Einrichtung

* Unter 'Instanz hinzufügen' ist das _Visu Tile_-Modul unter dem Hersteller 'Wilkware' aufgeführt.
Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

_Einstellungsbereich:_

> 📄 Inhalt ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Quelle                              | _Skript_: Ein Skript schickt den Inhalt per `WWXVT_SetContent` (siehe unten), die Kachel merkt sich den letzten Stand auch über einen Neustart. _Bestehende HTML-Variable_: zeigt eine vorhandene String-Variable an.
HTML-Variable                       | Die bestehende Variable (nur sichtbar bei Quelle _Bestehende HTML-Variable_)
Vollbild zeigt                      | _HTML-Inhalt_ (Standard) oder _Liste der Unterobjekte_: Dann zeigt nur die Kachel das HTML, das Vollbild die sichtbaren Objekte unter der Instanz (z. B. Links auf Variablen) und die Pfeile der Kachel führen direkt dorthin. Versteckte Objekte wie das Kachelskript erscheinen nicht.
Letzter Aufruf                      | Steht rechts neben der Quelle: Zeitpunkt, zu dem ein Skript zuletzt `WWXVT_SetContent` aufgerufen hat, auch wenn sich der Inhalt nicht geändert hat (nur bei Quelle _Skript_). Welches Skript das war, kann das Modul nicht erkennen; zum Abgleich dient „Zuletzt ausgeführt“ der Skripte in der Konsole.

Inhalt per Skript setzen (`12345` = ID der Kachel-Instanz):

```php
WWXVT_SetContent(12345, '<div class="wwx-bar"><span>Test</span></div>');
```

Bleibt der Inhalt gleich, wird nichts an die Kachel gesendet. Den Inhalt setzen nur Skripte, aus der Visualisierung heraus lässt er sich nicht ändern.

> 🖱️ Klicks ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Zielskript                          | Skript, das bei einem Klick startet. Ohne Auswahl wird das aus der Vorlage angelegte Kachelskript genommen. Es bekommt `$_IPS['KEY']` (Schlüssel aus `data-refresh`) und `$_IPS['ARGS']` (geprüfte Argumente als JSON). Wird das gewählte Zielskript gelöscht, geht die Instanz sofort auf Status 203 und Klicks laufen ins Leere (kein Ausweichen auf das Kachelskript).
Schlüssel                           | Erlaubte Schlüssel, je Schlüssel und Parameter eine Zeile mit den erlaubten Werten (kommagetrennt). Ganzzahlige Bereiche wie `5-10` oder `-5-5` sind möglich, `*` erlaubt jeden Wert. Eine Zeile ohne Parameter erlaubt nur den Schlüssel. Ein Klick mit einem Parameter, der für den Schlüssel nicht eingetragen ist (z. B. Tippfehler `filtr=1`), wird abgewiesen. Unvollständige oder doppelte Zeilen werden beim Übernehmen als Warnung im Meldungsfenster gemeldet.
Inhalt aktualisieren höchstens alle … Sekunden | So oft darf ein Klick ohne Argumente (typisch: Aktualisieren-Knopf ↻) das Zielskript höchstens starten, gerechnet ab der letzten Aktualisierung dieser Kachel (auch per Timer oder Ereignis) bzw. dem letzten Klick auf denselben Schlüssel. Andere Kacheln mit demselben Zielskript zählen nicht mit. Ein Klick dazwischen zeigt am Knopf „Gerade erst aktualisiert“. 0 = keine Begrenzung.

Die Schlüssel denkt man sich selbst aus, sie müssen nur zum HTML passen. Ein Knopf mit `data-refresh="licht" data-args="an=1"` braucht die Zeile Schlüssel `licht`, Parameter `an`, Werte `0, 1`; ein Knopf ohne `data-args` nur eine Zeile mit dem Schlüssel.

Beispiel wie im Webhook-Skript von WwxTileVisu:

Schlüssel   | Parameter | Erlaubte Werte
----------- | --------- | --------------
wetter      |           |
meldungen   | filter    | 0, 1, 2
heizung     | temp      | 18-24
suche       | text      | *

Im Zielskript:

```php
$key = $_IPS['KEY'] ?? '';
$args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
if ($key === 'heizung') {
    $temp = (int) ($args['temp'] ?? 20);
    // … Gerät schalten
}
// Inhalt neu aufbauen und an die Kachel schicken
WWXVT_SetContent(12345, '<div class="wwx-bar">…</div>');
```

Antwort an `wwx.js`: `ok` (Fehler färbt den Knopf in der Fehlerfarbe, Meldung als Tooltip), `skipped` (↻ zu früh geklickt, die Kachel zeigt die Meldung als Hinweis am Knopf), `message`. Ein abgewiesener Klick (kein Zielskript, unbekannter Schlüssel, unbekannter Parameter, Wert nicht erlaubt) erscheint nur am Knopf und im Debug (`ProcessClick` mit Schlüssel, Argumenten und Antwort), nicht im Meldungsfenster.

Bricht das Zielskript mit einem Fehler ab, meldet die Kachel „Skriptfehler“ (Ausgabe im Debug und als Warnung im Meldungsfenster). Eine eigene Meldung am Knopf geht über eine Exception:

```php
if (!$online) {
    throw new Exception('Gerät offline'); // erscheint als Tooltip am Knopf
}
```

> 📂 Objekte öffnen ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Objekte                             | Zuordnung Schlüssel → Objekt (Variable, Instanz, Kategorie …). Ein Element mit `data-open="schluessel"` öffnet das Objekt als maximierte Kachel. Das Objekt muss von der Startkategorie der Visualisierung aus erreichbar sein. Zeilen ohne Schlüssel oder Objekt werden beim Übernehmen als Warnung im Meldungsfenster gemeldet.

Die Kachel gibt die Zuordnung als `wwx.objects` an `wwx.js` weiter, im Inhalt stehen nur die Schlüssel. Schlüssel ohne Objekt sind in der Kachel gesperrt (mit Hinweis).

```html
<span class="wwx-btn" data-open="programm">Schnell/Mix</span>
```

Die Verbindung zur Zentrale wird wie bei Geräten über „Gateway ändern“ eingestellt. Ohne aktive Zentrale zeigt die Kachel einen Hinweis und die Instanz einen Fehlerstatus. Ebenso meldet die Instanz ein eingetragenes Zielskript, das es nicht mehr gibt.

_Aktionsbereich:_

> 🚀 Aktion ausführen ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Skript aus Vorlage anlegen          | Nur bei Quelle _Skript_. Legt das Kachelskript (Ident `Content`) versteckt unter der Instanz an, aus einer der Vorlagen in der Tabelle unten. Ist noch kein Zielskript gewählt oder gibt es das gewählte nicht mehr, wird das neue Skript oben unter _Klicks_ eingetragen. Schlüssel und Parameter, die die Vorlage braucht, werden mit ihren erlaubten Werten in die Schlüssel-Liste eingetragen; mit _Übernehmen_ werden sie gespeichert und der Inhalt einmal aufgebaut. Braucht die Vorlage keine neuen Schlüssel, baut das Skript den Inhalt sofort auf. Füllt schon ein Skript die Kachel, warnt der Dialog, weil sich beide Skripte gegenseitig überschreiben würden. Gibt es das Kachelskript schon, heißt der Knopf _Ersetzen_: Nach einer Rückfrage wird der Code durch die Vorlage überschrieben (auch eigene Änderungen und eingetragene Variablen-IDs), das Skript selbst, sein Name und seine Ereignisse bleiben. Schlüssel der alten Vorlage bleiben in der Liste stehen.
Zentrale abfragen                   | Zeigt, welche Zentrale die Kachel nutzt und welche Version von `wwx.js` sie unter welcher Adresse liefert

Vorlagen für das Kachelskript (alle mit gleichem Aufbau: Klicks, Werte lesen, Inhalt bauen, senden, Links zu Leitfaden und Demo):

Vorlage     | Inhalt                                                                 | Schlüssel
----------- | ---------------------------------------------------------------------- | ---------
Systeminfo  | Symcon-Version und Laufzeit, Fußzeile mit Aktualisieren-Knopf          | `refresh`
Liste       | Meldungen mit Browser-Filter, Suche, Zähler, Leer-Zustand und Fußzeile | `refresh`
Bedienung   | Auswahl, Schalter, Stepper und Schieberegler                           | `control` (mode, power, pre, level)
Kennzahlen  | Kennzahlen, Werte mit Sollbereich, Verlaufskurve aus dem Archiv        | `refresh`
Gerät       | Gerätebild mit Status, Programm (`data-open`), Steuerung, Fortschritt  | `device` (cmd, pv)
Leer        | Nur der Aufbau mit Platzhalter                                         | –

Die Vorlagen zeigen Beispielwerte. Oben im Skript stehen die IDs der Variablen. Mit 0 läuft eine Bedien-Vorlage im Demo-Modus: Die Kachel zeigt nur den geklickten Wert und schaltet nichts. Mit eingetragener ID schaltet das Skript die Variable per `RequestAction` und liest sie per `GetValue`. Direkt nach einem Klick zeigt die Kachel den geklickten Wert, weil manche Geräte ihn erst etwas später melden.

Damit die Kachel Änderungen von selbst zeigt, am Skript je Variable ein Ereignis bei Variablenänderung anlegen oder einen Timer. Das Ereignis holt auch den tatsächlichen Wert nach, falls das Gerät einen geklickten Wert nicht übernimmt.

### 5. Statusvariablen

Das Modul legt keine Statusvariablen an.

### 6. Darstellungen

Das Modul legt keine Darstellungen an.

### 7. Visualisierung

Das Modul kann direkt oder als Link in die Kachel-Visualisierung eingebunden werden.  
Die Kachel zeigt den Inhalt aus Skript oder HTML-Variable mit den Stilen von WwxTileVisu.

* Der Inhalt kann reiner Inhalt (z. B. `<div class="wwx-bar">…</div>`) oder ein vollständiges Dokument sein.
* Ändert sich der Inhalt, tauscht die Kachel nur den Inhalt aus, ohne neu zu laden.
* Die Kachel übernimmt die Sprache von Symcon für Zahlen und Zeiten, ein eigenes `<html lang="…">` im Inhalt (vollständiges Dokument) hat Vorrang.
* Die Ränder der Kachel (oben, seitlich, unten) kommen von Symcon. Für Inhalte, die die ganze Kachel füllen sollen (z. B. SVG-Grafiken), lassen sie sich pro Kachel im Inhalt abschalten oder ändern:

```html
<style>:root { --wwx-body-margin: 0; }</style>
```

Die Werte gehen wie bei `padding` (oben, rechts, unten, links) und brauchen eine Einheit (`25px`, nicht `25`). Variablen je Seite gibt es nicht. Soll sich nur eine Seite ändern, die anderen mit den Werten von Symcon angeben:

```html
<!-- nur oben 25px, die anderen Seiten wie von Symcon -->
<style>:root { --wwx-body-margin: 25px var(--margin-side) var(--margin-bottom); }</style>
<!-- nur links 0 -->
<style>:root { --wwx-body-margin: var(--margin-top) var(--margin-side) var(--margin-bottom) 0; }</style>
```

`--margin-top`, `--margin-side` und `--margin-bottom` selbst zu überschreiben wirkt nicht, das Modul setzt sie direkt am `<html>`-Element.

Bleibt danach ein Scrollbalken, liegt es meist am Inline-SVG: Es sitzt auf der Grundlinie, darunter bleiben ein paar Pixel frei. Abhilfe schafft `svg { display: block; }`, für eine füllende Grafik zusätzlich `width: 100%; height: 100%;` mit `viewBox` statt fester Pixelgrößen.

Hinweise zum Aufbau von HTML-Inhalten, eigenem JavaScript, Bedienung und zur Umstellung bestehender HTML-Variablen: [Best Practice](BEST-PRACTICE.md).

### 8. Befehlsreferenz

```php
void WWXVT_SetContent(int $InstanzID, string $Content);
```

Setzt den Inhalt der Kachel (nur bei Quelle _Skript_). `$Content` ist reiner Inhalt oder ein vollständiges Dokument. Offene Kacheln zeigen ihn sofort, die Kachel merkt ihn sich auch über einen Neustart.

### 9. Versionshistorie

v1.2.20261216

* _NEU_: „Skript aus Vorlage anlegen“ kann ein vorhandenes Kachelskript ersetzen (nach Rückfrage), Skript und Ereignisse bleiben erhalten
* _NEU_: Hinweis auf das Ereignis bzw. den Timer im Formular und in allen Vorlagen
* _NEU_: Ein Klick auf ↻ innerhalb der eingestellten Zeit zeigt „Gerade erst aktualisiert“ am Knopf
* _FIX_: Vorlagen _Bedienung_ und _Gerät_ zeigen nach einem Klick den geklickten Wert, auch wenn das Gerät ihn erst später meldet
* _FIX_: Teilen sich mehrere Kacheln ein Zielskript, sperrt ein Klick in der einen nicht mehr den Aktualisieren-Knopf ↻ der anderen
* _FIX_: „Sperrzeit“ heißt jetzt „Inhalt aktualisieren höchstens alle … Sekunden“, das angelegte Skript „Kachelskript“ statt „Inhalt“ (vorhandene Skripte behalten ihren Namen)
* _FIX_: Beschriftungen der Eingabefelder vereinheitlicht

v1.1.20261213

* _NEU_: Ein Klick mit einem Parameter, der für den Schlüssel nicht eingetragen ist, wird mit „Unbekannter Parameter“ abgewiesen (bisher wurde der Parameter still verworfen)
* _NEU_: Das Formular zeigt den Zeitpunkt des letzten Aufrufs von `WWXVT_SetContent`
* _NEU_: „Skript aus Vorlage anlegen“ bietet neue Vorlagen (Liste, Bedienung, Kennzahlen, Gerät, Leer) mit einheitlichem Aufbau, trägt Schlüssel samt Parametern und erlaubten Werten ein, trägt das neue Skript als Zielskript ein und warnt, wenn schon ein Skript die Kachel füllt
* _NEU_: Beispiel für Schlüssel und Parameter im Formular
* _FIX_: Neuer Inhalt, der kommt, während ein Schieberegler gezogen wird, wartet jetzt bis zum Loslassen. Bisher sprang der Regler zurück und schickte den Zwischenwert ab
* _NEU_: Die Kachel gibt ihrer Seite die Sprache von Symcon mit (`<html lang>`, ein eigenes `lang` im Inhalt hat Vorrang), Zahlen und Texte von wwx.js folgen damit der Systemsprache statt dem Browser
* _NEU_: Vorlagen _Kennzahlen_ und _Gerät_ geben Zahlen mit `data-wwx-number` aus
* _NEU_: Doku: Link auf den Design-Leitfaden, Ränder abschalten (`--wwx-body-margin`), Inline-SVG ohne Scrollbalken, Best Practice um Bausteine und Anlegen per Skript/KI-Agent ergänzt

v1.0.20261212

* _NEU_: Initialversion

## Danksagung

Ich möchte mich für die Unterstützung bei der Entwicklung dieser Bibliothek bedanken bei ...

* _[bumaas](https://github.com/bumaas)_ : für die gemeinsame Entwicklung des Konzepts der Modul-Kachel sowie für die ausführlichen Tests, Code-Reviews und die wertvollen Rückmeldungen aus Sicht von Bediener und KI 👍

Vielen Dank!

## Entwickler

Seit nunmehr über 10 Jahren fasziniert mich das Thema Haussteuerung. In den letzten Jahren betätige ich mich auch intensiv in der Symcon Community und steuere dort verschiedenste Skript und Module bei. Ihr findet mich dort unter dem Namen @pitti ;-)

[![GitHub](https://img.shields.io/badge/GitHub-@wilkware-181717.svg?style=for-the-badge&logo=github)](https://wilkware.github.io/)

## Spenden

Die Software ist für die nicht kommerzielle Nutzung kostenlos, über eine Spende bei Gefallen des Moduls würde ich mich freuen.

[![PayPal](https://img.shields.io/badge/PayPal-spenden-00457C.svg?style=for-the-badge&logo=paypal)](https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=8816166)

## Lizenz

Namensnennung - Nicht-kommerziell - Weitergabe unter gleichen Bedingungen 4.0 International

[![Licence](https://img.shields.io/badge/License-CC_BY--NC--SA_4.0-EF9421.svg?style=for-the-badge&logo=creativecommons)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
