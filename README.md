[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Omada Controller <!-- omit in toc -->

Anbindung eines TP-Link Omada Software Defined Networking (SDN) Controllers an Symcon über die offizielle Open API des Controllers.

> [!WARNING]
> Die Library befindet sich in der Testphase. Statusvariablen und Funktionen können sich bis zur Version 1.00 noch ändern.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [Vorbemerkungen](#vorbemerkungen)
  - [Zur Library](#zur-library)
  - [Zur Integration von Geräten](#zur-integration-von-geräten)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltene Module](#4-enthaltene-module)
  - [Omada IO](#omada-io)
  - [Omada Konfigurator](#omada-konfigurator)
  - [Omada Site](#omada-site)
  - [Omada AP](#omada-ap)
  - [Omada Switch](#omada-switch)
  - [Omada Agile Series Switch](#omada-agile-series-switch)
  - [Omada Gateway](#omada-gateway)
  - [Omada Clients](#omada-clients)
  - [Omada Discovery](#omada-discovery)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)
- [7. Rechtliche Hinweise](#7-rechtliche-hinweise)

## 1. Funktionsumfang

- Anmeldung am Omada Controller über die Open API, wahlweise mit Client-ID und Secret oder mit API-Key (Controller ab 6.4).
- Discovery findet Omada Controller im lokalen Netz und legt die Omada IO an.
- Konfigurator zum Anlegen der Instanzen für Sites, Gateways, Access Points, Switches und Clients.
- Zentrale Abfrage aller Geräte und Clients in einem einstellbaren Intervall.
- Sofortige Aktualisierung bei Ereignissen des Controllers (z. B. Client verbunden oder getrennt) über Syslog.
- Site: Übersicht der Geräte, freie Switch-Ports, PoE-Leistung, Alarme, Schalter je SSID.
- Gesundheitsfaktoren der Site (Netzwerk, Geräte, Clients, WLAN, WAN) wie in den Insights des Controllers.
- Firmware: verfügbare Updates je Gerät anzeigen und starten; PoE eines Switch-Ports neu starten.
- Eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor (Neustart, Ortung, LED, Firmware, Ports, PoE, Clients, SSID).
- Testdaten: anonymisierte Rohdaten je Gerät als Datei, z. B. für Fehlermeldungen im Forum.
- Access Points: Zustand, Health-Wert, Auslastung, Clients und Datenraten je Band, LED, Ortung, Neustart.
- Switches: Zustand, Health-Wert, Link, Geschwindigkeit, LAG und PoE je Port, Ports und PoE schalten, LED, Ortung, Neustart.
- Gateways: Zustand, Temperatur, Health-Wert, öffentliche IP, je WAN-Port Verbindung, Internetzugang, Raten, Auslastung, Latenz und Paketverlust, je Port Art, Link, Geschwindigkeit und angeschlossenes Omada-Gerät, Ports, PoE und Internetverbindung schalten.
- Clients: Anzahl der Clients, Anwesenheit ausgewählter Clients, Clients sperren, entsperren und neu verbinden.
- Eigene Kacheln für die Kachel-Visualisierung: Topologie der Site, Switch- und Gateway-Frontpanel, Access Point und Client-Liste.

## Vorbemerkungen

### Zur Library

Die Library nutzt ausschließlich die Open API (Northbound API) des Omada Controllers. Geräte werden nicht direkt angesprochen, sondern immer über den Controller.

Das Modul für Omada-Gateways ist nach der Herstellerdoku umgesetzt und mit Testdaten eines Nutzers (ER8411) geprüft, aber noch nicht live an einem Gateway getestet.

### Zur Integration von Geräten

Im Omada Controller muss unter `Settings` > `Platform Integration` > `Open API` ein Zugang angelegt werden. Je nach Art des Zugangs werden Client-ID und Client-Secret oder der API-Key in der [Omada IO](Omada%20IO/) eingetragen, dazu die Omada-ID des Controllers (steht auf derselben Seite). Am einfachsten legt die [Omada Discovery](Omada%20Discovery/) die Omada IO samt Adresse und Omada-ID an.

> [!IMPORTANT]
> Das Client-Secret bzw. den API-Key zeigt der Controller nur einmal beim Anlegen an. Der Zugang benötigt eine Rolle mit Schreibrechten, wenn Geräte geschaltet oder Syslog über die Instanz eingerichtet werden sollen.

Für die sofortige Aktualisierung bei Ereignissen sendet der Controller seine Meldungen per Syslog an einen UDP Socket in Symcon. Die Einrichtung übernimmt die [Omada IO](Omada%20IO/) per Knopfdruck.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Omada Software Controller, Hardware Controller oder Cloud-Based Controller mit aktivierter Open API, ab Controller-Version 5.12 (getestet mit Controller 6.4). Ältere Controller, z. B. ein OC200 mit Firmware 1.x, haben keine Open API und werden nicht unterstützt.

## 3. Software-Installation

Über den Module Store die Library `Omada Controller` installieren: Im Module Store nach „Omada Controller“ suchen (vollständiger Name) und die Library hinzufügen.

![Module Store](imgs/install.png)

## 4. Enthaltene Module

### [Omada IO](Omada%20IO/)

Anmeldung am Omada Controller, zentrale Abfrage der Geräte und Clients, Empfang der Ereignisse per Syslog und Weiterleitung aller Anfragen der anderen Instanzen.

### [Omada Konfigurator](Omada%20Configurator/)

Listet die Sites, Geräte und Clients des Controllers auf und legt die passenden Instanzen an.

### [Omada Site](Omada%20Site/)

Übersicht einer Site: verbundene Geräte, freie Switch-Ports, PoE-Leistung, Alarme, Schalter je SSID. Kachel mit der Topologie der Site.

### [Omada AP](Omada%20AP/)

Instanz für einen Omada Access Point mit Zustand, Auslastung und Clients je Band, LED, Ortung und Neustart. Eigene Kachel.

### [Omada Switch](Omada%20Switch/)

Instanz für einen Omada Switch mit Link und PoE je Port, Ports und PoE schalten, LED, Ortung und Neustart. Kachel mit Frontpanel.

### [Omada Agile Series Switch](Omada%20Switch%20ES/)

Wie [Omada Switch](Omada%20Switch/), für Switches der Omada Agile Series (ES).

### [Omada Gateway](Omada%20Gateway/)

Instanz für ein Omada Gateway mit Zustand, Temperatur, öffentlicher IP und dem Zustand und der Auslastung der WAN-Ports, Ports, PoE und Internetverbindung schalten, Ortung und Neustart. Kachel mit Frontpanel und WAN-Verbindungen.

### [Omada Clients](Omada%20Clients/)

Clients einer Site: Anzahl, Anwesenheit ausgewählter Clients, sperren, entsperren und neu verbinden. Kachel mit Client-Liste und Schnellfilter.

### [Omada Discovery](Omada%20Discovery/)

Findet Omada Controller im lokalen Netz und legt die Omada IO mit Adresse und Omada-ID an.

## 5. Anhang

### 1. GUID der Module

| Modul                     | Typ          | GUID                                   |
| ------------------------- | ------------ | -------------------------------------- |
| Omada IO                  | Splitter     | {8A16DB7A-4364-BD9F-6655-C9D50E243F30} |
| Omada Konfigurator        | Konfigurator | {5C9AA2D9-28F0-D21E-C9DF-E3FCF7F07A6E} |
| Omada Discovery           | Discovery    | {BA79492F-F51E-9F38-05A4-3585315E32D6} |
| Omada Site                | Gerät        | {4A7755CB-D758-0FBB-D8BE-98842C9F03F8} |
| Omada AP                  | Gerät        | {B2DEEBE5-6C9A-0670-D140-FCE85057B1C2} |
| Omada Switch              | Gerät        | {DCC8CDD7-7DB3-4901-A220-887CD79A33C4} |
| Omada Agile Series Switch | Gerät        | {2E8E4A0D-8A60-4D85-8C92-1F34A611BFEC} |
| Omada Gateway             | Gerät        | {E0E191D9-4950-4579-AFA9-2F650830A7A4} |
| Omada Clients             | Gerät        | {22C955CC-6574-4837-9689-875E2DC0DB8E} |

### 2. Changelog

Version 0.99 Build 12:

**Neue Funktionen und Aktionen**

- Omada IO: Auf einem Slave im StandBy einer Replikation meldet sich die IO nicht am Controller an und sendet keine Anfragen (Status 106 `StandBy (Replikation)`).
- Omada IO: Nach dem Befördern zum Master stellt die IO das Syslog-Ziel der Sites vom bisherigen Master auf die eigene Adresse um.
- Omada Switch, Omada Switch ES, Omada Gateway: Neue Port-Variablen heißen nach dem Portnamen im Controller, z. B. `Kamera PoE` statt `Port 1 PoE`. Der Schalter „Port aktiv“ heißt nur wie der Port. Vorhandene Variablen behalten ihren Namen.
- Omada Switch, Omada Switch ES, Omada Gateway: Neues Panel „Namen der Port-Variablen“ mit Präfix, Portnummer, Typ und Suffix. Mit der Option „Variablen automatisch umbenennen“ (Standard aus) folgen auch vorhandene Port-Variablen dem Portnamen im Controller, selbst vergebene Namen werden dabei überschrieben.
- Omada Switch, Omada Switch ES, Omada AP: Neue Schaltfläche `Jetzt abfragen` und Funktion `OMADA_Update`, lesen Zustand, Konfiguration und Clients des Geräts sofort.
- Omada Switch, Omada Switch ES, Omada Gateway: Neue Option „Geschwindigkeit je Port als Variablen“ (Standard aus), z. B. `Kamera Geschwindigkeit` mit `1 Gbit/s`.
- Omada Switch, Omada Switch ES, Omada Gateway: Die Optionen für weitere Port-Variablen stehen im Formular im Panel „Zusätzliche Statusvariablen“.

Version 0.99 Build 11:

**Fehlerbehebungen**

- Omada Clients: Bei Controllern, die die Abfrage aller bekannten Clients nicht kennen (Fehler -1600), blieb die Liste `Anwesenheit` im Formular leer, und die Kachel zeigte keine gesperrten Clients. Die Instanz liest dann die Online-Clients und die bekannten Clients über eine andere Abfrage. Fehlt auch diese, zeigt die Liste die Online-Clients mit einem Hinweis.

Version 0.99:

**Neue Funktionen und Aktionen**

- Omada Site, Omada Clients: Button `Testdaten sammeln` (`OMADA_CollectTestData`). Die Testdaten aller Module enthalten zusätzlich die Symcon-Version.

**Geändertes Verhalten**

- Omada IO: Das Formular zeigt das aktuell am Controller eingetragene Syslog-Ziel jeder Site (diese Instanz, anderes Ziel, aus) und wann zuletzt eine Syslog-Meldung ankam. Es warnt, wenn die Ereignisse für Verbinden und Trennen der Clients in den Protokolleinstellungen abgeschaltet sind.
- Omada IO: Die Zusammenfassung zeigt den Host auch bei geschlossener Verbindung.
- Omada Konfigurator: Die Zusammenfassung zeigt den Host der verbundenen Omada IO.
- Omada Site: Bedienvorgänge am Controller erscheinen in `Letztes Ereignis` als lesbarer Text statt als JSON.
- Omada Site: Kennt der Controller die Abfrage der SSIDs oder der Topologie nicht (ältere Controller-Versionen, Fehler -1600), überspringt die Instanz sie und fragt die übrigen Werte weiter ab. Bisher brach die Abfrage dort mit einer Fehlermeldung ab.
- Omada Clients: Kennt der Controller die Liste der bekannten und gesperrten Clients nicht (ältere Controller-Versionen, Fehler -1600), fragt die Instanz sie nicht mehr ab und meldet keinen Fehler mehr (nur im Debug).
- Omada Gateway: Kennt das Gateway die Port-Details nicht (ältere Firmware, Fehler -1600), zeigt die Kachel die Ports trotzdem: WAN-Ports mit Link und Geschwindigkeit aus dem WAN-Status, bei LAN-Ports ohne Omada-Gerät ist der Link unbekannt. Für diese Ports entsteht keine Link-Variable.
- Statusvariablen mit Intervallen oder Auswahlwerten werden genau mit den Feldern der Symcon-Dokumentation angelegt. Präfixe und Suffixe der Darstellungen werden übersetzt, wenn eine Übersetzung vorhanden ist.
- Kacheln: In der Symcon-App (Android) lassen sich die Kacheln nicht mehr mit zwei Fingern zoomen und der Inhalt verschiebt sich nicht mehr. Suchtext und Scrollposition bleiben beim Maximieren und Zurück erhalten. Der Untertitel der 1×1-Kachel wird nicht mehr abgeschnitten.

**Fehlerbehebungen**

- Statusvariablen mit Intervallen oder Auswahlwerten (Zustand der Geräte, Warnzähler und Gesundheitswerte der Site, Link, LED, Anwesenheit) wurden unter Symcon 9.1 nicht angelegt. Im Log stand bei jedem Abruf `Cannot auto-convert value for parameter PresentationOptional (Type is not supported)` und `Objekt mit Ident … wurde nicht gefunden`.

Version 0.98:

- Omada Switch, Omada Agile Series Switch: Die Kachel zeigt je Port die Geschwindigkeit und die Anschlussart (RJ45, SFP, Combo) und kennzeichnet Ports in einem LAG, mit Nummer und zugehörigen Ports. Die LAG-Nummer ist nach der Herstellerdoku umgesetzt, noch nicht an einem Switch mit LAG geprüft.
- Omada Switch, Omada Agile Series Switch, Omada Gateway: Einheitliche Farben der Ports in der Kachel: grün = verbunden, gelb = verbunden mit 10/100 Mbit/s oder Halbduplex, rot = WAN-Port ohne Internet, grau = keine Verbindung. Deaktivierte Ports sind abgeblendet statt rot. Das Schild `LAN` am Gateway entfällt, Schilder gibt es nur noch für WAN, LAG, SFP, SFP+, Combo und USB.
- Omada Switch, Omada Agile Series Switch, Omada Gateway: Details des Ports als Tooltip, wenn die Maus über dem Port steht.
- Omada Switch, Omada Agile Series Switch: Die Portliste der Kachel zeigt nur noch verbundene und deaktivierte Ports.
- Omada Site: Geschwindigkeiten in der Topologie in der Schreibweise der Sprache (`2,5G`) und auch für 5, 25 und 100 Gbit/s.
- Testdaten sammeln: Bei Switches zusätzlich mit Geschwindigkeit, Anschlussart und LAG der Ports.

Version 0.97:

- Omada Gateway: Ports aktivieren und deaktivieren, PoE je Port schalten und neu starten sowie die Internetverbindung je WAN-Port herstellen und trennen, in der Kachel und per Instanzfunktion. Neue Optionen für die Variablen `Port n aktiv`, `Port n PoE` und `Port n Internetverbindung` (Standard aus) und `Geschützte Ports`. Nach der Herstellerdoku umgesetzt, noch nicht an einem Gateway geprüft.
- Omada Gateway: Die Aktionen `Port aktivieren oder deaktivieren`, `PoE eines Ports schalten` und `PoE eines Ports neu starten` gibt es auch für Gateways. Die Aktion `Switch-Port aktivieren oder deaktivieren` heißt jetzt `Port aktivieren oder deaktivieren`.
- Omada Switch, Omada Agile Series Switch, Omada AP, Omada Site: Schalter in der Kachel (Port, PoE, LED, Ortung, SSID) führen die Aktion der Statusvariable aus, also auch eine dort hinterlegte eigene Aktion.
- Omada Switch, Omada Agile Series Switch: Die Schalter für Port und PoE gibt es in der Kachel nur noch mit den Variablen (Optionen `Schalter „Port aktiv“` bzw. `Schalter „PoE“`). Ohne diese Optionen zeigt die Kachel die Ports nur an; „PoE neu starten“ bleibt verfügbar.

Version 0.96:

- Omada Gateway: Eigene Kachel mit Frontpanel aller Ports (WAN/LAN, Bauform, Link, Geschwindigkeit, angeschlossenes Omada-Gerät, PoE), den WAN-Verbindungen mit Raten und Auslastung und den belegten LAN-Ports.
- Omada Gateway: Neue Option `Verbindung je LAN-Port als Variablen` (Variablen `Port n Verbindung`, Standard aus).

Version 0.95:

- Omada Discovery: Controller ohne Open API (vor Version 5.12) erscheinen mit dem Zusatz „(keine Open API)“ und lassen sich nicht mehr anlegen.

Version 0.94:

- Omada Gateway: WAN-Download- und Upload-Rate korrigiert (der Controller liefert KiB/s, angezeigt wurden bisher rund 2,4 % zu wenig). SFP-WAN-Ports und USB-Modem werden jetzt ebenfalls als WAN-Port erfasst. Ein WAN-Port ohne Adresse zeigt eine leere IP-Adresse statt `0.0.0.0`. Meldet das Gateway als öffentliche IP-Adresse seine eigene LAN-Adresse, wird sie nicht mehr übernommen.
- Omada Gateway: Neue Variablen `Temperatur` sowie `WAN n Auslastung Download` und `WAN n Auslastung Upload` (Anteil der im Controller eingestellten Bandbreite).
- Omada AP, Omada Switch und Omada Gateway: Neue Variable `Gesundheit` (Health-Wert laut Controller, Abfrage alle 5 Minuten). Liefert der Controller keinen Wert, wird keine Variable angelegt.
- Testdaten sammeln: IPv6-Adressen, die aus der MAC-Adresse gebildet sind (EUI-64), werden jetzt ebenfalls ersetzt.
- Kacheln (Site, Clients, Access Point, Switch): Aussehen an das einheitliche Kachel-Design angeglichen. Die Akzentfarbe der Visualisierung steht nur noch für Bedienung (gewählt, an), Zustände haben einheitliche Farben (in Ordnung grün, Warnung gelb, Fehler in der Fehlerfarbe der Visualisierung), Balken die Diagrammfarbe. Geräte im Neustart oder Update erscheinen in der Topologie gelb statt orange.
- Omada Site: Die SSID-Schalter der Kachel sind jetzt Schalter statt gefüllter Schaltflächen.
- Omada Clients: Die breite Kachel zeigt links die Anzahl der Clients mit den Zählern WLAN, LAN, Gast und Gesperrt (Klick setzt den Filter) und rechts die Liste mit Filter und Suche.
- Omada AP: Die Ortung ist in der Kachel jetzt ein Schalter; die Client-Liste steht in einer eigenen Gruppe.

Version 0.93:

- Omada Site, Omada Clients und Geräte: Ist die Omada IO nicht aktiv oder getrennt, ruhen die zyklischen Abfragen (bisher jede Minute die Meldung „Instanz hat keine aktive übergeordnete Instanz“ im Log). Sobald die Omada IO wieder aktiv ist, laufen sie von selbst weiter.
- Omada Konfigurator: Ist die Omada IO nicht aktiv (z. B. direkt nach dem Anlegen über die Discovery), nennt der Hinweis das jetzt und bietet den Knopf „Omada IO öffnen“. Ohne verbundene Omada IO erscheint ein eigener Hinweis.

Version 0.92:

- Omada Discovery: Legt jetzt den Omada Konfigurator samt Omada IO und UDP Socket an (bisher nur die Omada IO) und ordnet vorhandene Konfiguratoren über die Omada-ID ihrer IO zu. Omada IO ohne Konfigurator erscheinen grün; `Erstellen` legt den Konfigurator an der vorhandenen IO an.

Version 0.91:

- Omada Discovery: Die Suche erzeugt ihren Schlüssel jetzt mit einer eigenen OpenSSL-Konfiguration (scheiterte auf Systemen ohne nutzbare `openssl.cnf`). Kann die Suche nicht starten, nennt das Formular den Grund statt „kein Controller gefunden“; der Hinweis auf NAT erscheint nur noch, wenn der Spezialschalter `NATSupport` gesetzt ist.

Version 0.90:

- Erste veröffentlichte Version (Testphase).

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 6. Lizenz

[Custom NC-SA](LICENSE)

## 7. Rechtliche Hinweise

Diese Library ist ein privates, unabhängiges Projekt. Es besteht keine Verbindung zur TP-Link Deutschland GmbH (Düsseldorf) oder zu anderen Gesellschaften der TP-Link-Gruppe. Die Library wird von diesen Unternehmen weder unterstützt noch geprüft oder freigegeben.

Die Kenntnisse über die Schnittstelle stammen aus der frei verfügbaren Dokumentation der Omada Open API des Herstellers.

TP-Link und Omada sind Marken bzw. eingetragene Marken ihrer jeweiligen Inhaber. Sie werden hier nur verwendet, um die kompatiblen Geräte und Programme zu bezeichnen.
