[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Gateway <!-- omit in toc -->

Instanz für ein Omada Gateway (Router), das von einem TP-Link Omada SDN Controller verwaltet wird.

> [!WARNING]
> Das Modul ist nach der Open-API-Dokumentation des Controllers (Version 6.4) umgesetzt. Die Werte sind an den Testdaten eines Gateways (ER8411) geprüft, die Instanz selbst lief noch nicht an einem echten Gateway. Rückmeldungen sind willkommen: Mit dem Knopf `Testdaten sammeln` lassen sich die anonymisierten Rohdaten des Gateways als Datei herunterladen und im Symcon-Forum anhängen. Sie sind die Grundlage für weitere Werte.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
  - [Konfigurationsseite](#konfigurationsseite)
  - [Aktionsbereich](#aktionsbereich)
  - [Instanzstatus](#instanzstatus)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Zustand des Gateways (Verbindungszustand inkl. Neustart, Firmware-Update und Einrichtung), CPU- und Speicherauslastung, Temperatur, Health-Wert, Startzeitpunkt, Firmwareversion, IP-Adresse und öffentliche IP-Adresse.
- Je WAN-Port: Verbindung, Internetzugang, IP-Adresse, Download- und Upload-Rate, Auslastung von Download und Upload, Latenz, Paketverlust und Anbieter.
- Je Port: Art (WAN, LAN, USB-Modem), Bauform (Kupfer, SFP, SFP+), Link, Geschwindigkeit, angeschlossenes Omada-Gerät, gesperrt laut Konfiguration und PoE (nur wenn der Controller es meldet). Optional die Verbindung je LAN-Port und die Geschwindigkeit je Port als Variable.
- Ports aktivieren und deaktivieren, PoE je Port ein- und ausschalten und neu starten (nur Ports mit PoE), Internetverbindung je WAN-Port herstellen und trennen.
- Schutz vor dem Abschalten des Ports, an dem der Omada Controller hängt, sowie frei wählbarer weiterer Ports. Aktive WAN-Ports lassen sich nicht deaktivieren, nur ihre Internetverbindung trennen.
- Eigene Kachel mit Frontpanel der Ports, den WAN-Verbindungen und den belegten LAN-Ports.
- Bedienung: Ortung (LED blinkt) und Neustart.

Die Werte aus der Geräteliste kommen aus dem zentralen Abfragezyklus der [Omada IO](../Omada%20IO/). Nach jeder Abfrage liest die Instanz zusätzlich den Zustand der WAN-Ports (`gateways/{MAC}/wan-status`), die Temperatur, die Auslastung der WAN-Ports und die Port-Details (`gateways/{MAC}/port-details`). Der Health-Wert und die Portliste (Art WAN/LAN) werden alle 5 Minuten abgefragt.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eingerichtete [Omada IO](../Omada%20IO/)
- Omada Gateway, das vom Controller verwaltet wird

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

> [!TIP]
> Instanzen dieses Moduls werden am einfachsten über den [Omada Konfigurator](../Omada%20Configurator/) angelegt. Er trägt Site-ID und MAC-Adresse ein und verbindet die Instanz mit der Omada IO.

Eine manuell angelegte Instanz muss mit der Omada IO verbunden werden. Site-ID und MAC-Adresse sind dann selbst einzutragen.

### Konfigurationsseite

| Eigenschaft            | Name     | Typ    | Standardwert | Beschreibung                                                                          |
| ---------------------- | -------- | ------ | ------------ | ------------------------------------------------------------------------------------- |
| Site-ID                | `SiteId` | string | (leer)       | ID der Site im Omada Controller, zu der das Gateway gehört (interne ID, nicht der Name). |
| MAC-Adresse des Geräts | `MAC`    | string | (leer)       | MAC-Adresse des Gateways, z. B. `AA-BB-CC-DD-EE-FF` oder `AA:BB:CC:DD:EE:FF`.            |
| Verbindung je LAN-Port als Variablen | `PortLink` | boolean | `false` | Legt je LAN-Port die Variable `<Portname> Verbindung` an. Die Kachel zeigt alle Ports auch ohne diese Variablen. |
| Geschwindigkeit je Port als Variablen | `PortSpeed` | boolean | `false` | Legt je WAN- und LAN-Port die Variable `<Portname> Geschwindigkeit` an |
| Schalter „Port aktiv“ je Port als Variablen | `PortSwitch` | boolean | `false` | Schaltbare Variable `<Portname>` je Port, den der Controller als schaltbar meldet |
| Schalter „PoE“ je Port als Variablen | `PortPoeSwitch` | boolean | `false` | Schaltbare Variable `<Portname> PoE` je Port mit PoE |
| Schalter „Internetverbindung“ je WAN-Port als Variablen | `PortInternetSwitch` | boolean | `false` | Schaltbare Variable `<Portname> Internetverbindung` je WAN-Port |
| Geschützte Ports (nicht abschaltbar, z. B. Uplink: 8, 10) | `ProtectedPorts` | string | (leer) | Portnummern, die sich nicht deaktivieren und deren Internetverbindung sich nicht trennen lässt, getrennt durch Komma, Semikolon oder Leerzeichen (z. B. `8, 10`) |

Die Optionen von „Geschwindigkeit je Port als Variablen“ bis „Schalter „Internetverbindung“ je WAN-Port als Variablen“ stehen im aufgeklappten Panel „Zusätzliche Statusvariablen“.

Fehlt Site-ID oder MAC-Adresse, bleibt die Instanz inaktiv (Status 104) und empfängt keine Daten.

Im zugeklappten Panel „Namen der Port-Variablen“ (letztes Element des Formulars):

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| ----------- | ---- | --- | ------------ | ------------ |
| Variablen automatisch umbenennen | `RenameVariables` | boolean | `false` | Vorhandene Port-Variablen folgen bei jeder Abfrage dem Portnamen im Controller und diesen Einstellungen. Selbst vergebene Variablennamen werden überschrieben |
| Präfix | `NamePrefix` | string | | Text vor dem Namen, Leerzeichen am Ende mit eingeben |
| Portnummer voranstellen | `NameNumber` | boolean | `false` | Nummer vor dem Portnamen |
| Typ hinten anstellen | `NameType` | boolean | `true` | Inhalt der Variable hinter dem Portnamen, z. B. `PoE` oder `Verbindung` |
| Typ „aktiv“ weglassen | `NameOmitActive` | boolean | `true` | Der Schalter „Port aktiv“ heißt nur wie der Port |
| Suffix | `NameSuffix` | string | | Text hinter dem Namen, Leerzeichen am Anfang mit eingeben |

Beispiele für Port 1 mit dem Portnamen `Kamera` und Port 5 mit dem Standardnamen `Port5` des Controllers (Schalter „Port aktiv“ und „PoE“):

| Einstellung | Port 1 | Port 5 |
| ----------- | ------ | ------ |
| Standard | `Kamera`, `Kamera PoE` | `Port5`, `Port5 PoE` |
| Portnummer voranstellen | `1 Kamera`, `1 Kamera PoE` | `5 Port5`, `5 Port5 PoE` |
| Präfix `Port` mit Leerzeichen, Portnummer voranstellen | `Port 1 Kamera`, `Port 1 Kamera PoE` | `Port 5 Port5`, `Port 5 Port5 PoE` |
| Typ „aktiv“ nicht weglassen | `Kamera aktiv`, `Kamera PoE` | `Port5 aktiv`, `Port5 PoE` |
| Typ nicht anstellen | `Kamera`, `Kamera` | `Port5`, `Port5` |

Liefert der Controller für einen Port keinen Namen, steht dort `Port` mit der Nummer, z. B. `Port 5 PoE`.

Neue Variablen erhalten ihren Namen immer nach diesen Einstellungen. Danach gehört der Name Ihnen und wird nicht mehr geändert, außer die Option „Variablen automatisch umbenennen“ ist eingeschaltet: Heißt der Port im Controller später `Garten`, wird aus `Kamera PoE` der Name `Garten PoE`. Das gilt auch für Variablen, die Sie selbst umbenannt haben.

Der Port, an dem der Omada Controller hängt, wird aus der Topologie erkannt und ist immer geschützt.

> [!WARNING]
> Abwählen einer Port-Option löscht ihre Variablen samt Archivdaten. Die Kachel zeigt alle Ports auch ohne Variablen; die Schalter in der Kachel gibt es aber nur mit den Variablen.

Beispiel:

```php
IPS_SetProperty(12345, 'SiteId', '0123456789abcdef01234567');
IPS_SetProperty(12345, 'MAC', 'AA-BB-CC-DD-EE-FF');
IPS_ApplyChanges(12345);
```

### Aktionsbereich

| Schaltfläche      | Funktion                                                                  |
| ----------------- | ------------------------------------------------------------------------- |
| Ortung ein        | Schaltet die Ortung ein (`OMADA_Locate($id, true)`).                      |
| Ortung aus        | Schaltet die Ortung aus (`OMADA_Locate($id, false)`).                     |
| Gerät neu starten | Startet das Gateway nach einer Sicherheitsabfrage neu (`OMADA_Reboot($id)`). |
| Testdaten sammeln | Stellt die anonymisierten Rohdaten des Geräts als JSON-Datei zum Download bereit, z. B. für Fehlermeldungen im Forum (`OMADA_CollectTestData($id)`). |
| Firmware-Update starten | Startet nach einer Sicherheitsabfrage das Online-Update auf die neueste Firmware (`OMADA_StartFirmwareUpdate($id)`). |

> [!CAUTION]
> Ein Neustart des Gateways unterbricht den Internetzugang des ganzen Netzes, bis das Gateway wieder bereit ist.

### Instanzstatus

| Code | Bedeutung                                                                                   |
| ---- | ------------------------------------------------------------------------------------------- |
| 102  | Aktiv                                                                                       |
| 104  | Inaktiv, Site-ID oder MAC-Adresse fehlt                                                     |
| 201  | Gerät am Controller nicht gefunden: Das Gateway fehlte in 3 Abfragen in Folge in der Geräteliste |

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt, sobald der Controller den jeweiligen Wert liefert. Werte, die der Controller nicht meldet, erzeugen keine Variable.

| Name                   | Ident          | Typ     | Beschreibung                                                                 |
| ---------------------- | -------------- | ------- | ---------------------------------------------------------------------------- |
| Verbindungszustand     | `Status`       | integer | Zustand laut Controller (Getrennt, Verbunden, Ausstehend, Heartbeat ausgeblieben, Isoliert, Neustart, Firmware-Update, Wird eingerichtet). |
| CPU-Auslastung         | `CpuUtil`      | integer | in %                                                                         |
| Speicherauslastung     | `MemUtil`      | integer | in %                                                                         |
| Temperatur             | `Temperature`  | float   | in °C                                                                        |
| Gesundheit             | `Health`       | integer | Health-Wert laut Controller (gesunde Geräte melden 10)                       |
| Läuft seit             | `RunningSince` | integer | Startzeitpunkt (Datum/Uhrzeit)                                               |
| Firmwareversion        | `Firmware`     | string  |                                                                              |
| Neueste Firmware | `FirmwareLatest` | string | Neueste Firmware laut Controller (Abfrage alle 5 Minuten). |
| Firmware-Update verfügbar | `FirmwareUpdate` | boolean | `Ja`, wenn die neueste Firmware von der installierten abweicht. |
| IP-Adresse             | `IPAddress`    | string  | IP-Adresse des Gateways im LAN                                               |
| Öffentliche IP-Adresse | `PublicIP`     | string  | Öffentliche IP-Adresse laut Controller (nur, wenn sie nicht der LAN-Adresse entspricht) |
| Ortung                 | `Locate`       | boolean | Ortung ein/aus (bedienbar); zeigt den zuletzt gesendeten Befehl              |
| WAN n Verbindung       | `WanNLink`     | boolean | Link des WAN-Ports (Verbunden/Getrennt)                                      |
| WAN n Internet         | `WanNInternet` | boolean | Internetzugang über diesen Port (Online/Offline)                             |
| WAN n IP-Adresse       | `WanNIP`       | string  | IP-Adresse des WAN-Ports                                                     |
| WAN n Download         | `WanNDownload` | float   | Empfangsrate in Mbit/s                                                       |
| WAN n Upload           | `WanNUpload`   | float   | Senderate in Mbit/s                                                          |
| WAN n Auslastung Download | `WanNDownloadLoad` | float | Anteil der im Controller eingestellten Download-Bandbreite in %           |
| WAN n Auslastung Upload | `WanNUploadLoad` | float | Anteil der im Controller eingestellten Upload-Bandbreite in %               |
| WAN n Latenz           | `WanNLatency`  | integer | in ms                                                                        |
| WAN n Paketverlust     | `WanNLoss`     | float   | in %                                                                         |
| WAN n Anbieter         | `WanNProvider` | string  | Name des Anbieters laut Controller                                           |
| \<Portname\> Verbindung      | `PortNLink`    | boolean | Link des LAN-Ports (Verbunden/Getrennt), nur mit der Option `Verbindung je LAN-Port als Variablen` |
| \<Portname\> Geschwindigkeit | `PortNSpeed` | integer | Geschwindigkeit der Verbindung: 0 = Keine Verbindung, 1 = 10 Mbit/s, 2 = 100 Mbit/s, 3 = 1 Gbit/s, 4 = 2,5 Gbit/s, 5 = 10 Gbit/s, 6 = 5 Gbit/s, 7 = 25 Gbit/s, 8 = 100 Gbit/s (nur mit der Option `PortSpeed`) |
| \<Portname\>           | `PortNEnable`  | boolean | Port aktiviert/deaktiviert, bedienbar (nur mit der Option `PortSwitch`) |
| \<Portname\> PoE             | `PortNPoeEnable` | boolean | PoE ein/aus, bedienbar (nur Ports mit PoE, nur mit der Option `PortPoeSwitch`) |
| \<Portname\> Internetverbindung | `PortNInternet` | boolean | Internetverbindung des WAN-Ports herstellen/trennen, bedienbar (nur mit der Option `PortInternetSwitch`) |

`n` ist die Portnummer des Gateways. Berücksichtigt werden alle WAN-Ports (auch SFP-WAN und USB-Modem) sowie WAN/LAN-Ports, die als WAN eingestellt sind. Ein Port ohne Adresse hat eine leere IP-Adresse. `<Portname> Verbindung` gibt es nur für LAN-Ports und für WAN/LAN-Ports, die als LAN eingestellt sind.

> [!IMPORTANT]
> Das Schalten von Ports, PoE und Internetverbindung ist nach der Open-API-Dokumentation umgesetzt und noch nicht an einem Gateway geprüft. Rückmeldungen dazu bitte im Forum.

> [!NOTE]
> Für LAN-Ports liefert der Controller keinen Link-Zustand. Ein Port mit angeschlossenem Omada-Gerät (z. B. Switch) gilt als verbunden. Ohne Omada-Gerät gilt ein Port als getrennt, wenn er 10 Mbit/s Halbduplex meldet und noch keine Daten übertragen hat; so melden sich freie Ports. Ein echtes 10-Mbit/s-Gerät ohne Datenverkehr erscheint deshalb als getrennt.

> [!NOTE]
> Die WAN-Raten sind an einem ER8411 geprüft: Sie stimmen mit der Auslastung überein, die der Controller selbst anzeigt.
> Einige Gateways melden als öffentliche IP-Adresse ihre eigene LAN-Adresse. In diesem Fall bleibt die Variable `Öffentliche IP-Adresse` leer bzw. wird nicht angelegt; die Adressen der WAN-Ports stehen in `WAN n IP-Adresse`.

## 6. Visualisierung

### Kachel Visualisierung

Das Modul bringt eine eigene Kachel mit. Sie passt sich der Größe an:

- **1 × 1:** Anzahl der WAN-Ports mit Internetzugang.
- **3 × 2:** Kopfzeile mit Verbindungszustand, WAN online und aktiven Ports, darunter die WAN-Verbindungen (Download und Upload in Mbit/s) und die belegten LAN-Ports.
- **7 × 4 und maximiert:** zusätzlich Temperatur, CPU, Speicher und Gesundheit in der Kopfzeile und ein Frontpanel aller Ports. Unter der Nummer stehen das angeschlossene Omada-Gerät bzw. die Beschreibung des WAN-Ports und die Geschwindigkeit, bei WAN-Ports mit Link der Internetzugang (grüne bzw. rote Weltkugel). Darunter die WAN-Verbindungen mit Raten und Auslastung sowie die belegten LAN-Ports. Neustart und Firmware-Update (wenn verfügbar) stehen nach einer Sicherheitsabfrage in der Überschrift der WAN-Gruppe.

Farben und Schilder der Ports (bei Switch und Gateway gleich):

| Anzeige | Bedeutung |
| ------- | --------- |
| Grün | Verbunden (ab 1 Gbit/s oder Geschwindigkeit nicht bekannt) |
| Gelb | Verbunden, aber nur mit 10 oder 100 Mbit/s oder im Halbduplex |
| Rot | Nur Gateway: WAN-Port verbunden, aber ohne Internet |
| Grau | Keine Verbindung |
| Abgeblendet mit „Aus“ | Port im Controller deaktiviert |
Die Form der Buchse zeigt die Anschlussart: RJ45 als Buchse, SFP und SFP+ als flacher Schacht, USB als Symbol. Ein Schild über der Buchse gibt es nur bei Besonderheiten: `WAN` (blau), sonst `SFP`, `SFP+` oder `USB`.

Fährt man mit der Maus über einen Port, erscheinen seine Details als Liste (Portzustand, Verbindung, Geschwindigkeit, Typ, angeschlossenes Gerät, Internet, Raten, PoE). Auf Touch-Geräten zeigt das Port-Fenster dieselben Angaben.

Ein Klick auf einen Port oder eine Zeile zeigt die Details des Ports. Dort gibt es, jeweils mit Sicherheitsabfrage, „Trennen“/„Verbinden“ für die Internetverbindung, „Port deaktivieren“/„Port aktivieren“, „PoE ausschalten“/„PoE einschalten“ und „PoE neu starten“. Die Schalter erscheinen nur, wenn die zugehörige Variable angelegt ist (Optionen `PortInternetSwitch`, `PortSwitch`, `PortPoeSwitch`). Die Kachel führt die Aktion der Variable aus, also auch eine eigene Aktion, die dort hinterlegt ist; ist die Aktion abgeschaltet, ist der Schalter gesperrt. An geschützten Ports und an aktiven WAN-Ports ist „Port deaktivieren“ gesperrt und mit einem Hinweis versehen.

![Kachel 7 × 4](imgs/tile_instance_7x4.png)

![Kachel 3 × 2](imgs/tile_instance_3x2.png)

![Kachel 1 × 1](imgs/tile_instance_1x1.png)

Die Bilder zeigen die Testdaten eines ER8411 (Adressen ersetzt).

### WebFront Visualisierung

Das WebFront zeigt die Statusvariablen. Font-Awesome-Symbole (z. B. bei den WAN-Variablen) werden im klassischen WebFront nicht angezeigt.

## 7. PHP-Befehlsreferenz

```php
bool OMADA_Reboot(integer $InstanzID);
```

Startet das Gateway neu. Rückgabe `true`, wenn der Controller den Befehl angenommen hat.

```php
OMADA_Reboot(12345);
```

```php
bool OMADA_Locate(integer $InstanzID, bool $Enable);
```

Schaltet die Ortung (blinkende LED) ein (`true`) oder aus (`false`).

```php
OMADA_Locate(12345, true);
```

```php
bool OMADA_UpdateWanStatus(integer $InstanzID);
```

Liest den Zustand der WAN-Ports sofort. Wird sonst nach jeder Abfrage der Omada IO automatisch ausgeführt.

```php
OMADA_UpdateWanStatus(12345);
```

```php
bool OMADA_SetPortEnabled(integer $InstanzID, integer $Port, bool $Enable);
```

Aktiviert (`true`) oder deaktiviert (`false`) einen Port. Die Instanz kennt die Ports erst nach der ersten Abfrage. Geschützte Ports und WAN-Ports mit Link lassen sich nicht deaktivieren.

```php
OMADA_SetPortEnabled(12345, 5, false);
```

```php
bool OMADA_SetPortPoe(integer $InstanzID, integer $Port, bool $Enable);
```

Schaltet PoE an einem Port ein (`true`) oder aus (`false`). Nur für Ports, für die der Controller eine PoE-Einstellung meldet.

```php
OMADA_SetPortPoe(12345, 3, true);
```

```php
bool OMADA_RecoverPoe(integer $InstanzID, integer $Port);
```

Startet die PoE-Versorgung eines Ports neu; das angeschlossene Gerät wird kurz ausgeschaltet. Nicht an geschützten Ports.

```php
OMADA_RecoverPoe(12345, 3);
```

```php
bool OMADA_SetWanConnection(integer $InstanzID, integer $Port, bool $Connect);
```

Stellt die Internetverbindung eines WAN-Ports her (`true`) oder trennt sie (`false`), wie „Verbinden“/„Trennen“ in der Oberfläche des Controllers. Die Internetverbindung geschützter Ports lässt sich nicht trennen.

```php
OMADA_SetWanConnection(12345, 4, false);
```

```php
string OMADA_CollectTestData(integer $InstanzID);
```

Sammelt die Rohdaten aller Endpunkte, die das Modul für dieses Gerät auswertet, und liefert sie anonymisiert als JSON in Form einer Data-URL (`data:application/json;base64,…`). MAC-Adressen, öffentliche IP-Adressen und IPv6-Adressen, die aus der MAC-Adresse gebildet sind, werden durch Platzhalter ersetzt, Seriennummern und Schlüssel entfernt; Adressen im LAN bleiben erhalten. Fehler einzelner Endpunkte stehen mit im Ergebnis. Der Knopf `Testdaten sammeln` bietet die Datei in der Konsole zum Download an.

```php
echo OMADA_CollectTestData(12345);
```

Fehler (z. B. Controller nicht erreichbar) werden als Meldung ausgegeben, die Funktionen liefern dann `false`.

### Firmware-Update starten

```php
bool OMADA_StartFirmwareUpdate(integer $InstanzID);
```

Startet das Online-Update auf die neueste Firmware aus der Cloud des Herstellers. Das Gerät startet dabei neu und ist einige Minuten nicht erreichbar; der Verbindungszustand zeigt währenddessen `Firmware-Update`. Ob ein Update verfügbar ist, zeigt die Variable `Firmware-Update verfügbar`. Rückgabe `true`, wenn der Controller den Befehl angenommen hat (z. B. Fehler `Die Firmware ist bereits aktuell.`).

```php
OMADA_StartFirmwareUpdate(12345);
```

> [!NOTE]
> Das Update wurde an einem Access Point live geprüft (gleicher Aufruf), an diesem Gerätetyp noch nicht.

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Bedienbar sind die Variable `Ortung` und, wenn die Optionen gewählt sind, `<Portname>`, `<Portname> PoE` und `<Portname> Internetverbindung`.

Zusätzlich bringt die Library eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor mit (Kategorie der Instanz):

- `Gerät neu starten`
- `Gerät orten` (an/aus)
- `Firmware-Update starten`
- `Port aktivieren oder deaktivieren` (Port, an/aus)
- `PoE eines Ports schalten` (Port, an/aus)
- `PoE eines Ports neu starten` (Port)

## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog).

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
