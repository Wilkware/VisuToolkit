# 🧩 Visu Kachel (Visu Tile)

[![Home](https://img.shields.io/badge/Home-wilkware.de-0b1830.svg?style=flat-square)](https://wilkware.de/module/visutoolkit/)
[![Version](https://img.shields.io/badge/Symcon-PHP--Modul-red.svg?style=flat-square)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Product](https://img.shields.io/badge/Symcon%20Version-9.1-blue.svg?style=flat-square)](https://www.symcon.de/produkt/)
[![Version](https://img.shields.io/badge/Modul%20Version-1.0-orange.svg?style=flat-square)](https://github.com/Wilkware/VisuToolkit)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg?style=flat-square)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Actions](https://img.shields.io/github/actions/workflow/status/wilkware/VisuToolkit/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/Wilkware/VisuToolkit/actions)

Zeigt eine HTML-Variable flackerfrei als Kachel in der Kachel-Visualisierung an und gibt Klicks an ihr Skript weiter.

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

* Zeigt HTML-Inhalt mit [WwxTileVisu](https://github.com/Wilkware/WwxTileVisu) als Modul-Kachel in der Kachel-Visualisierung an, auch im Vollbild.
* Flackerfrei: Die Kachel lädt einmal, danach kommt bei jeder Änderung nur der neue Inhalt. Filter und relative Zeiten von `wwx.js` werden danach neu angewendet.
* Während der Bedienung (Klick, laufender Knopf) hält die Kachel neue Inhalte kurz zurück, damit Zwischenstände erhalten bleiben.
* Quelle ist ein Skript, das den Inhalt per `IPS_RequestAction` an die Kachel schickt, oder eine bestehende HTML-Variable. Diese darf auch ein vollständiges Dokument wie für die HTML-Box enthalten.
* Klicks (Aktualisieren-Knopf, Aktions-Badges und -Knöpfe mit `data-refresh`, Stepper) laufen über die Visualisierung und sind damit über deren Passwort abgesichert, ein offener Webhook ist nicht nötig. Die Kachel prüft Schlüssel und Werte, hält eine Sperrzeit ein und startet dann ihr Zielskript.
* Die Instanz selbst ist die Kachel: Sie wird direkt (oder per Link) in die Visualisierung gehängt.
* Auf Knopfdruck legt die Instanz ein Inhaltsskript aus einer Vorlage an, das Inhalt und Klicks in einem Skript behandelt.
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
Quelle                              | _Skript_: Ein Skript schickt den Inhalt per `IPS_RequestAction` (siehe unten), die Kachel merkt sich den letzten Stand auch über einen Neustart. _Bestehende HTML-Variable_: zeigt eine vorhandene String-Variable an.
HTML-Variable                       | Die bestehende Variable (nur sichtbar bei Quelle _Bestehende HTML-Variable_)

Inhalt per Skript setzen (`12345` = ID der Kachel-Instanz):

```php
IPS_RequestAction(12345, 'Content', '<div class="wwx-bar"><span>Test</span></div>');
```

Bleibt der Inhalt gleich, wird nichts an die Kachel gesendet.

> 🖱️ Klicks ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Zielskript                          | Skript, das bei einem Klick startet. Ohne Auswahl wird das aus der Vorlage angelegte Inhaltsskript genommen. Es bekommt `$_IPS['KEY']` (Schlüssel aus `data-refresh`) und `$_IPS['ARGS']` (geprüfte Argumente als JSON).
Schlüssel                           | Erlaubte Schlüssel, je Schlüssel und Parameter eine Zeile mit den erlaubten Werten (kommagetrennt). Eine Zeile ohne Parameter erlaubt nur den Schlüssel.
Sperrzeit                           | Sekunden, in denen ein erneuter Klick ohne Argumente das Zielskript nicht startet (ab dem letzten Lauf des Skripts, ein Lauf per Timer zählt mit). 0 = keine Sperre.

Beispiel wie im Webhook-Skript von WwxTileVisu:

Schlüssel   | Parameter | Erlaubte Werte
----------- | --------- | --------------
wetter      |           |
meldungen   | filter    | 0, 1, 2
heizung     | temp      | 18, 19, 20, 21, 22

Im Zielskript:

```php
$key = $_IPS['KEY'] ?? '';
$args = json_decode($_IPS['ARGS'] ?? '[]', true) ?: [];
if ($key === 'heizung') {
    $temp = (int) ($args['temp'] ?? 20);
    // … Gerät schalten
}
// Inhalt neu aufbauen und an die Kachel schicken
IPS_RequestAction(12345, 'Content', '<div class="wwx-bar">…</div>');
```

Antwort an `wwx.js`: `ok` (Fehler färbt den Knopf in der Fehlerfarbe, Meldung als Tooltip), `skipped` (Sperrzeit), `message`.

Die Verbindung zur Zentrale wird wie bei Geräten über „Gateway ändern“ eingestellt. Ohne aktive Zentrale zeigt die Kachel einen Hinweis.

_Aktionsbereich:_

> 🚀 Aktion ausführen ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Skript aus Vorlage anlegen          | Legt das Inhaltsskript (Ident `Content`) versteckt unter der Instanz an und führt es einmal aus (nur bei Quelle _Skript_). Die Vorlage zeigt Symcon-Version und Laufzeit mit Aktualisieren-Knopf. Der Schlüssel `refresh` dafür wird in die Schlüssel-Liste eingetragen und muss nur noch übernommen werden.
Zentrale abfragen                   | Zeigt, welche Zentrale die Kachel nutzt und welche Version von `wwx.js` sie unter welcher Adresse liefert

### 5. Statusvariablen

Das Modul legt keine Statusvariablen an.

### 6. Darstellungen

Das Modul legt keine Darstellungen an.

### 7. Visualisierung

Das Modul kann direkt oder als Link in die Kachel-Visualisierung eingebunden werden.  
Die Kachel zeigt den Inhalt aus Skript oder HTML-Variable mit den Stilen von WwxTileVisu.

* Der Inhalt kann reiner Inhalt (z. B. `<div class="wwx-bar">…</div>`) oder ein vollständiges Dokument sein.
* Ändert sich der Inhalt, tauscht die Kachel nur den Inhalt aus, ohne neu zu laden.

### 8. Befehlsreferenz

Das Modul stellt keine direkten Funktionsaufrufe zur Verfügung.

### 9. Versionshistorie

v1.0.20261210

* _NEU_: Initialversion

## Entwickler

Seit nunmehr über 10 Jahren fasziniert mich das Thema Haussteuerung. In den letzten Jahren betätige ich mich auch intensiv in der Symcon Community und steuere dort verschiedenste Skript und Module bei. Ihr findet mich dort unter dem Namen @pitti ;-)

[![GitHub](https://img.shields.io/badge/GitHub-@wilkware-181717.svg?style=for-the-badge&logo=github)](https://wilkware.github.io/)

## Spenden

Die Software ist für die nicht kommerzielle Nutzung kostenlos, über eine Spende bei Gefallen des Moduls würde ich mich freuen.

[![PayPal](https://img.shields.io/badge/PayPal-spenden-00457C.svg?style=for-the-badge&logo=paypal)](https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=8816166)

## Lizenz

Namensnennung - Nicht-kommerziell - Weitergabe unter gleichen Bedingungen 4.0 International

[![Licence](https://img.shields.io/badge/License-CC_BY--NC--SA_4.0-EF9421.svg?style=for-the-badge&logo=creativecommons)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
