# 🧩 Visu Zentrale (Visu Core)

[![Home](https://img.shields.io/badge/Home-wilkware.de-0b1830.svg?style=flat-square)](https://wilkware.de/module/visutoolkit/)
[![Version](https://img.shields.io/badge/Symcon-PHP--Modul-red.svg?style=flat-square)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Product](https://img.shields.io/badge/Symcon%20Version-9.1-blue.svg?style=flat-square)](https://www.symcon.de/produkt/)
[![Version](https://img.shields.io/badge/Modul%20Version-1.2-orange.svg?style=flat-square)](https://github.com/Wilkware/VisuToolkit)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg?style=flat-square)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Actions](https://img.shields.io/github/actions/workflow/status/wilkware/VisuToolkit/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/Wilkware/VisuToolkit/actions)

Zentrale des Visu Toolkits: liefert wwx.js und wwx.css an die Modul-Kacheln aus und hält sie aktuell.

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

* Liefert `wwx.js` und `wwx.css` aus [WwxTileVisu](https://github.com/Wilkware/WwxTileVisu) über einen eigenen WebHook (`/hook/visutoolkit<ID>/`) an die Modul-Kacheln (_Visu Tile_) aus.
* Die Dateien bringt das Modul mit, das Kopieren nach `/user` entfällt.
* Überträgt die Dateien komprimiert (gzip) und mit Cache-Headern, der Browser lädt sie nur bei einer neuen Version erneut.
* Die Kacheln hängen im Datenfluss an der Zentrale. Sie erfahren von ihr die aktuelle Version und werden bei neuen Dateien benachrichtigt.
* Es kann mehrere Zentralen geben, jede mit eigenem WebHook. Jede Kachel wählt ihre Zentrale, so lassen sich Kacheln für unterschiedliche Aufgaben trennen.
* Hält `wwx.js` und `wwx.css` ohne neues Modul-Release aktuell: Neuere Versionen mit gleicher Schnittstelle werden aus den GitHub-Releases von WwxTileVisu geladen (manuell oder automatisch). Größe und SHA-256 müssen zum Manifest passen, sonst wird nichts übernommen. Eine neue Hauptversion der Schnittstelle wird nur gemeldet.
* Ausgeliefert wird immer die neuere der beiden Versionen (mitgeliefert oder geladen).
* Farbmapping je Zentrale: Nuancen der Palette, Zuordnung der Rollenfarben (wahlweise mit der Fehlerfarbe des Designs) und die Kontrastschwelle für alle Kacheln dieser Zentrale.

### 2. Voraussetzungen

* Symcon ab Version 9.1

### 3. Installation

* Über den Modul Store das Modul _Visu Core_ installieren.
* Alternativ über das Modul Control folgende URL hinzufügen.  
`https://github.com/Wilkware/VisuToolkit` oder `git://github.com/Wilkware/VisuToolkit.git`

### 4. Einrichtung

* Unter 'Instanz hinzufügen' ist das _Visu Core_-Modul unter dem Hersteller 'Wilkware' aufgeführt.
Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

__Konfigurationsseite__:

_Einstellungsbereich:_

> 🔄 Aktualisierung ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Aktive Version                      | Version von `wwx.js` und `wwx.css`, die der WebHook ausliefert, und ihre Quelle (mitgeliefert oder GitHub). Sie steht auch als Kurzinfo neben der Instanz im Objektbaum.
Mitgelieferte Version               | Version, die das Modul mitbringt
Letztes Ergebnis                    | Zeitpunkt und Ergebnis der letzten Aktion (Prüfen, Installieren, Zurücksetzen), auch der automatischen Prüfung
Aktualisierung                      | _Nur manuell_ (Standard): nur über die Knöpfe im Aktionsbereich; _Automatisch_: prüft im Prüfintervall und installiert neuere Versionen mit gleicher Schnittstelle; _Nur mitgelieferte Version_: keine Verbindung zu GitHub, es wird immer die mitgelieferte Version ausgeliefert
Prüfintervall                       | Abstand der automatischen Prüfung in Tagen (nur bei _Automatisch_). Schlägt eine Prüfung fehl (z. B. GitHub nicht erreichbar), wird frühestens nach einem Tag erneut geprüft.

> 🎨 Farben ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Palette                             | Nuance der 7 Farben von WwxTileVisu (Grün, Blau, Gelb, Orange, Rot, Violett, Grau), vorbelegt mit den Standardfarben von `wwx.css`. Ausgeliefert wird nur, was vom Standard abweicht; transparent = Standardfarbe. Gedacht für Nuancen, z. B. ein etwas dunkleres Grün, nicht für andere Farbtöne. _Palette auf Standard zurücksetzen_ trägt wieder alle Standardfarben ein, wirksam mit _Änderungen übernehmen_.
Rollen                              | Welche Farbe für welche Bedeutung steht (Alle, Fehler, Ereignis, Warnung, Info, OK, Neutral; Klassen `is-…`), die Spalte _Wo zu sehen_ nennt je Rolle ein Beispiel: eine Palettenfarbe; ist eine eigene Farbe gesetzt, hat sie Vorrang. Vorbelegt mit der Zuordnung aus `wwx.css`. Alle Fehlerzustände (Knöpfe, Badges, `wwx-alert`, `wwx-state`, Bänder von Range und Spark) nutzen die Rolle Fehler (`--wwx-error`), Warnungen und OK-Zustände entsprechend ihre Rollen. _Rollen auf Standard zurücksetzen_ stellt die Zuordnung aus `wwx.css` wieder her und entfernt eigene Farben, wirksam mit _Änderungen übernehmen_.
Fehlerfarbe des Designs             | Schalter: Die Rolle Fehler nimmt die Fehlerfarbe des Visualisierungs-Designs (`--error-color`). Liefert das Design keine, gilt die Zuordnung der Rolle Fehler aus der Liste.
Kontrastschwelle                    | Schieberegler 50–90 %: bis zu dieser Helligkeit einer Farbfläche ist die Schrift hell, darüber dunkel (`--wwx-contrast-l`). 72 % ist der Standard, kleinere Werte (z. B. 60 %) ergeben mehr dunkle Schrift auf hellen Farben und damit besser lesbaren Text.

Die Farben gelten für alle Kacheln dieser Zentrale; mehrere Zentralen können unterschiedliche Farben haben. Nach einer Änderung laden offene Kacheln neu. Die Werte werden als `:root`-Variablen ausgeliefert und lassen sich im Inhalt einer Kachel per eigenem Style weiter überschreiben. Ungültige Einstellungen (z. B. Kontrast außerhalb 50–90 %, unbekannte Rolle) werden ignoriert und als Warnung im Meldungsfenster gemeldet.

_Aktionsbereich:_

> 🚀 Aktion ausführen ...

Aktion                              | Beschreibung
------------------------------------|--------------------------------------------
Jetzt prüfen                        | Fragt die neueste Version bei GitHub ab, ohne sie zu installieren
Neue Version installieren           | Lädt eine neuere Version und liefert sie aus
Auf mitgelieferte Version zurücksetzen | Verwirft die von GitHub geladene Version (nur aktiv, wenn eine neuere als die mitgelieferte geladen ist). Ist die mitgelieferte Version nach einem Modul-Update gleich neu oder neuer, verwirft die Zentrale die geladene von selbst. Im Modus _Automatisch_ kommt die neuere Version bei der nächsten Prüfung wieder, dauerhaft bleibt die mitgelieferte nur mit _Nur mitgelieferte Version_

Im Modus _Nur mitgelieferte Version_ sind die Knöpfe gesperrt. Fehler beim Prüfen oder Laden werden zusätzlich als Warnung im Meldungsfenster gemeldet.

> 🔧 Technische Details ...

Name                                | Beschreibung
------------------------------------|--------------------------------------------
Adresse                             | Adresse des WebHooks dieser Zentrale (`/hook/visutoolkit<ID>/`)
Kachel-URL                          | URL, mit der die Kacheln `wwx.js` laden (mit Versions-Hash)

Ist die Adresse schon belegt (etwa durch einen von Hand angelegten WebHook gleichen Namens), meldet die Zentrale einen Fehler.

### 5. Statusvariablen

Das Modul legt keine Statusvariablen an.

### 6. Darstellungen

Das Modul legt keine Darstellungen an.

### 7. Visualisierung

Es ist keine weitere Steuerung oder gesonderte Darstellung integriert.

### 8. Befehlsreferenz

Das Modul stellt keine direkten Funktionsaufrufe zur Verfügung.

### 9. Versionshistorie

v1.2.20261216

* _FIX_: Beschriftungen der Eingabefelder vereinheitlicht

v1.1.20261213

* _NEU_: Mitgeliefert wird WwxTileVisu v1.17.20261213 (`data-wwx-number` für Zahlen in der Sprache der Visu, Fehlerhinweis auf Touch-Geräten)
* _FIX_: Nach einem Modul-Update mit neuer mitgelieferter Version zeigte „Letztes Ergebnis“ weiter die alte Prüfung (z. B. „Version 1.16 ist aktuell“), jetzt steht dort, welche Version neu mitgeliefert wird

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
