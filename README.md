# 📦 Visu Toolkit

[![Home](https://img.shields.io/badge/Home-wilkware.de-0b1830.svg?style=flat-square)](https://wilkware.de)
[![Version](https://img.shields.io/badge/Symcon-PHP--Bibliothek-purple.svg?style=flat-square)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Product](https://img.shields.io/badge/Symcon%20Version-9.1-blue.svg?style=flat-square)](https://www.symcon.de/produkt/)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg?style=flat-square)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Actions](https://img.shields.io/github/actions/workflow/status/wilkware/VisuToolkit/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/Wilkware/VisuToolkit/actions)

Diese Modulbibliothek bringt die Bausteine von WwxTileVisu als Modul-Kacheln in die Kachel-Visualisierung von Symcon. Die Kacheln aktualisieren ihren Inhalt ohne Neuladen, die Anzeige bleibt dabei ruhig. Die Bibliothek ist in gemeinsamer Zusammenarbeit mit [bumaas](https://github.com/bumaas) entstanden.

Folgende Module beinhaltet diese Bibliothek:

- __Visu Zentrale (Visu Core)__ ([Dokumentation](VisuCore))  
    Stellt den Kacheln den Baukasten (Aussehen und Bedienung) bereit und hält ihn aktuell.

- __Visu Kachel (Visu Tile)__ ([Dokumentation](VisuTile))  
    Zeigt HTML-Inhalt aus einem Skript oder einer bestehenden Variable als Kachel an, aktualisiert ihn ohne Neuladen und gibt Klicks an ein Skript weiter.

## 📜 Historie

- 20261216: Kachelskript aus Vorlage ersetzen, Sperre je Kachel statt je Skript, Hinweis bei zu frühem Aktualisieren, Hinweise auf Ereignis und Timer, einheitliche Beschriftungen
- 20261213: Vorlagen nach Thema, letzter Aufruf von SetContent, unbekannte Parameter, Schieberegler-Fix, WwxTileVisu v1.17 mitgeliefert, Sprache der Kachel
- 20261212: Initialversion

## 🙏 Danksagung

Ich möchte mich für die Unterstützung bei der Entwicklung dieser Bibliothek bedanken bei ...

* _[bumaas](https://github.com/bumaas)_ : für die gemeinsame Entwicklung des Konzepts der Modul-Kachel sowie für die ausführlichen Tests, Code-Reviews und die wertvollen Rückmeldungen aus Sicht von Bediener und KI 👍

Vielen Dank!

## 👨‍💻 Entwickler

Seit nunmehr über 10 Jahren fasziniert mich das Thema Haussteuerung. In den letzten Jahren betätige ich mich auch intensiv in der Symcon Community und steuere dort verschiedenste Skript und Module bei. Ihr findet mich dort unter dem Namen @pitti ;-)

[![GitHub](https://img.shields.io/badge/GitHub-@wilkware-181717.svg?style=for-the-badge&logo=github)](https://wilkware.github.io/)

## 💰 Spenden

Die Software ist für die nicht kommerzielle Nutzung kostenlos, über eine Spende bei Gefallen der Bibliothek würde ich mich freuen.

[![PayPal](https://img.shields.io/badge/PayPal-spenden-00457C.svg?style=for-the-badge&logo=paypal)](https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=8816166)

## ©️ Lizenz

Namensnennung - Nicht-kommerziell - Weitergabe unter gleichen Bedingungen 4.0 International

[![Licence](https://img.shields.io/badge/License-CC_BY--NC--SA_4.0-EF9421.svg?style=for-the-badge&logo=creativecommons)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
