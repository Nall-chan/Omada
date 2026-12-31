[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada AP <!-- omit in toc -->

Instanz für einen Omada Access Point, der von einem TP-Link Omada SDN Controller verwaltet wird.

> [!WARNING]
> Die Library befindet sich in der Testphase (Version 0.90). Statusvariablen und Funktionen können sich bis zur Version 1.00 noch ändern.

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

- Zustand des Access Points (Verbindungszustand inkl. Neustart, Firmware-Update und Einrichtung), CPU- und Speicherauslastung, Startzeitpunkt, Firmwareversion und IP-Adresse.
- Upload- und Download-Rate des Access Points.
- Je Funkband (2,4 GHz, 5 GHz, 5 GHz-2, 6 GHz, soweit vorhanden) die Kanalauslastung und die Anzahl der verbundenen Clients.
- Anzahl der verbundenen WLAN-Clients.
- Bedienung: LED-Einstellung, Ortung (LED blinkt) und Neustart.
- Eigene Kachel für die Kachel Visualisierung mit Funkbändern, Raten, Bedienung und den WLAN-Clients des Access Points.

Die Instanz fragt den Controller nicht selbst zyklisch ab. Alle Werte kommen aus dem zentralen Abfragezyklus der [Omada IO](../Omada%20IO/) (Geräte- und Client-Liste der Site). Wie oft aktualisiert wird, legt die Eigenschaft `Aktualisierungsintervall` der Omada IO fest. Meldet die IO ein Ereignis (Syslog), fragt sie kurz danach zusätzlich ab.

Nur die LED-Einstellung liest die Instanz selbst aus der Gerätekonfiguration: 1 Sekunde nach dem ersten empfangenen Abfragezyklus und danach alle 300 Sekunden.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eine eingerichtete [Omada IO](../Omada%20IO/) mit Verbindung zum Omada Controller
- Ein vom Omada Controller verwalteter (adoptierter) Access Point

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

> [!TIP]
> Instanzen dieses Moduls werden am einfachsten über den [Omada Konfigurator](../Omada%20Configurator/) angelegt. Er trägt Site-ID und MAC-Adresse ein und verbindet die Instanz mit der Omada IO.

Eine manuell angelegte Instanz muss mit der Omada IO verbunden werden. Site-ID und MAC-Adresse sind dann selbst einzutragen.

### Konfigurationsseite

| Eigenschaft           | Name     | Typ    | Standardwert | Beschreibung                                                                                              |
| --------------------- | -------- | ------ | ------------ | --------------------------------------------------------------------------------------------------------- |
| Site-ID               | `SiteId` | string | (leer)       | ID der Site im Omada Controller, zu der der Access Point gehört (keine Bezeichnung, sondern die interne ID der Site). |
| MAC-Adresse des Geräts | `MAC`    | string | (leer)       | MAC-Adresse des Access Points, z. B. `AA-BB-CC-DD-EE-FF` oder `AA:BB:CC:DD:EE:FF`.                         |

Fehlt eine der beiden Angaben, bleibt die Instanz inaktiv (Status 104) und empfängt keine Daten.

Beispiel:

```php
IPS_SetProperty(12345, 'SiteId', '0123456789abcdef01234567');
IPS_SetProperty(12345, 'MAC', 'AA-BB-CC-DD-EE-FF');
IPS_ApplyChanges(12345);
```

### Aktionsbereich

| Schaltfläche       | Funktion                                                       |
| ------------------ | -------------------------------------------------------------- |
| Jetzt abfragen | Liest Zustand, Konfiguration und Clients des Geräts sofort (`OMADA_Update($id)`) |
| Ortung ein         | Schaltet die Ortung ein (`OMADA_Locate($id, true)`).           |
| Ortung aus         | Schaltet die Ortung aus (`OMADA_Locate($id, false)`).          |
| Gerät neu starten  | Startet den Access Point nach einer Sicherheitsabfrage neu (`OMADA_Reboot($id)`). |
| Testdaten sammeln | Stellt die anonymisierten Rohdaten des Geräts als JSON-Datei zum Download bereit, z. B. für Fehlermeldungen im Forum (`OMADA_CollectTestData($id)`). |
| Firmware-Update starten | Startet nach einer Sicherheitsabfrage das Online-Update auf die neueste Firmware (`OMADA_StartFirmwareUpdate($id)`). |

### Instanzstatus

| Code | Bedeutung                                                                                       |
| ---- | ----------------------------------------------------------------------------------------------- |
| 102  | Aktiv                                                                                           |
| 104  | Inaktiv, Site-ID oder MAC-Adresse fehlt                                                         |
| 201  | Gerät am Controller nicht gefunden: Der Access Point fehlte in 3 Abfragen in Folge in der Geräteliste der Site |

Taucht der Access Point wieder in der Geräteliste auf, wechselt die Instanz selbstständig zurück auf aktiv.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Die Statusvariablen werden erst angelegt, wenn der Controller den jeweiligen Wert liefert. Fehlt ein Wert in der Antwort des Controllers, behält die Variable ihren letzten Wert. Die Variable `Ortung` wird beim Übernehmen der Konfiguration angelegt, `LED` nach dem ersten Lesen der Gerätekonfiguration.

| Name                          | Ident                         | Typ     | Beschreibung                                                                                                                       |
| ----------------------------- | ----------------------------- | ------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| Verbindungszustand            | `Status`                      | integer | Zustand des Access Points am Controller, siehe Tabelle unten.                                                                     |
| CPU-Auslastung                | `CpuUtil`                     | integer | CPU-Auslastung in %.                                                                                                               |
| Speicherauslastung            | `MemUtil`                     | integer | Speicherauslastung in %.                                                                                                           |
| Läuft seit                    | `RunningSince`                | integer | Zeitpunkt des letzten Starts (Datum/Uhrzeit), berechnet aus letztem Kontakt und Laufzeit. Abweichungen unter 120 Sekunden werden ignoriert. |
| Firmwareversion               | `Firmware`                    | string  | Firmwareversion des Access Points.                                                                                                 |
| Neueste Firmware | `FirmwareLatest` | string | Neueste Firmware laut Controller (Abfrage alle 5 Minuten). |
| Firmware-Update verfügbar | `FirmwareUpdate` | boolean | `Ja`, wenn die neueste Firmware von der installierten abweicht. |
| Gesundheit | `Health` | integer | Health-Wert laut Controller (gesunde Geräte melden 10; Abfrage alle 5 Minuten). Fehlt der Wert, wird keine Variable angelegt. |
| IP-Adresse                    | `IPAddress`                   | string  | IP-Adresse des Access Points.                                                                                                      |
| Verbundene Clients            | `Clients`                     | integer | Anzahl der aktuell mit dem Access Point verbundenen Clients.                                                                       |
| Ortung                        | `Locate`                      | boolean | Ortung ein/aus (bedienbar). Zeigt den zuletzt gesendeten Befehl, nicht den vom Controller gelesenen Zustand.                       |
| LED                           | `Led`                         | integer | LED-Einstellung (bedienbar): `0` = Aus, `1` = An, `2` = Site-Einstellung.                                                          |
| Upload-Rate                   | `UploadRate`                  | float   | Upload-Rate des Access Points laut Controller in Mbit/s (der Controller liefert Byte/s).                                           |
| Download-Rate                 | `DownloadRate`                | float   | Download-Rate des Access Points laut Controller in Mbit/s (der Controller liefert Byte/s).                                         |
| Kanalauslastung 2.4 GHz       | `Radio2gUtil`                 | integer | Kanalauslastung des Funkbands in % (siehe Hinweis unten).                                                                          |
| Clients 2.4 GHz               | `Radio2gClients`              | integer | Anzahl der verbundenen Clients im Funkband.                                                                                        |
| Kanalauslastung 5 GHz         | `Radio5gUtil`                 | integer | wie oben, nur wenn der Access Point das Funkband meldet                                                                            |
| Clients 5 GHz                 | `Radio5gClients`              | integer | wie oben, nur wenn der Access Point das Funkband meldet                                                                            |
| Kanalauslastung 5 GHz-2       | `Radio5g2Util`                | integer | wie oben, nur bei Access Points mit zweitem 5-GHz-Funkmodul                                                                        |
| Clients 5 GHz-2               | `Radio5g2Clients`             | integer | wie oben, nur bei Access Points mit zweitem 5-GHz-Funkmodul                                                                        |
| Kanalauslastung 6 GHz         | `Radio6gUtil`                 | integer | wie oben, nur bei Access Points mit 6-GHz-Funkmodul                                                                                |
| Clients 6 GHz                 | `Radio6gClients`              | integer | wie oben, nur bei Access Points mit 6-GHz-Funkmodul                                                                                |

> [!NOTE]
> Die Kanalauslastung ist eine Annahme des Moduls: Sie wird als Summe aus Sende-, Empfangs- und Fremdanteil (`txUtil` + `rxUtil` + `interUtil` des Controllers) berechnet und auf 100 % begrenzt.

Werte des Verbindungszustands:

| Wert | Anzeige                | Bedeutung                                                         |
| ---- | ---------------------- | ----------------------------------------------------------------- |
| 0    | Getrennt               | Der Access Point ist nicht mit dem Controller verbunden.           |
| 1    | Verbunden              | Der Access Point ist verbunden und betriebsbereit.                |
| 2    | Ausstehend             | Der Access Point wartet auf die Übernahme durch den Controller.    |
| 3    | Heartbeat ausgeblieben | Der Controller hat die letzte Rückmeldung des Geräts nicht erhalten. |
| 4    | Isoliert               | Der Access Point hat keine Verbindung zum Netzwerk (z. B. Uplink getrennt). |
| 5    | Neustart               | Der Access Point startet neu.                                     |
| 6    | Firmware-Update        | Der Access Point aktualisiert seine Firmware.                     |
| 7    | Wird eingerichtet      | Der Controller überträgt die Konfiguration auf den Access Point.  |

## 6. Visualisierung

### Kachel Visualisierung

![Kachel 7 × 4](imgs/tile_instance_7x4.png)

![Kachel 3 × 2](imgs/tile_instance_3x2.png)

![Kachel 1 × 1](imgs/tile_instance_1x1.png)

![Darstellung Liste](imgs/tile_list.png)

Die Instanz bringt eine eigene Kachel mit. Ab Symcon 9.1 lässt sie sich zusätzlich maximiert öffnen. Der Inhalt passt sich der Kachelgröße an:

- **Kleinste Größe:** Anzahl der Clients und die Kanalauslastung je Funkband.
- **Kompakt:** Verbindungszustand, Anzahl der Clients, Download-Rate und je Funkband eine Karte mit Kanalauslastung (Balken, ab 70 % farblich hervorgehoben) und Anzahl der Clients.
- **Groß und maximiert:** zusätzlich Upload-Rate, CPU- und Speicherauslastung, die Bedienung und die Liste der WLAN-Clients.
  - LED-Auswahl `Aus` / `An` / `Site-Einstellung`
  - Ortung ein/aus
  - Neustart, mit Sicherheitsabfrage
  - WLAN-Clients des Access Points mit Signalstärke (Balken, Tooltip mit Signal in % und dBm), Funkband, SSID, Kennzeichen „Gast“, Verbindungsrate und Online-Zeit

LED und Ortung führen die Aktion der jeweiligen Variable aus, also auch eine eigene Aktion, die dort hinterlegt ist; ist die Aktion abgeschaltet, sind sie in der Kachel gesperrt.

Ist ein Firmware-Update verfügbar, zeigt die Kachel die Schaltfläche `Firmware aktualisieren` (mit Sicherheitsabfrage).

### WebFront Visualisierung

![WebFront](imgs/webfront.png)

Im klassischen WebFront werden nur die Statusvariablen angezeigt, die eigene Kachel steht dort nicht zur Verfügung. Die Statusvariablen verwenden Font-Awesome-Symbole, die das klassische WebFront nicht anzeigt.

## 7. PHP-Befehlsreferenz

Alle Funktionen geben `true` zurück, wenn der Controller den Befehl angenommen hat. Im Fehlerfall (fehlende Site-ID oder MAC-Adresse, keine Verbindung zum Controller, Fehlermeldung des Controllers) wird eine Fehlermeldung ausgegeben und `false` zurückgegeben.

```php
bool OMADA_Reboot(integer $InstanzID);
```

Startet den Access Point neu. Während des Neustarts zeigt die Variable `Verbindungszustand` den Wert `Neustart`.

Beispiel:

```php
OMADA_Reboot(12345);
```

---

```php
bool OMADA_Locate(integer $InstanzID, bool $Enable);
```

Schaltet die Ortung des Access Points ein (`true`, die LED blinkt) oder aus (`false`). Die Variable `Ortung` wird nach erfolgreichem Befehl auf den gesendeten Wert gesetzt.

Beispiel:

```php
OMADA_Locate(12345, true);
```

---

```php
bool OMADA_SetLed(integer $InstanzID, integer $Mode);
```

Stellt die LED des Access Points ein. Zulässige Werte für `$Mode`:

| Wert | Bedeutung                                       |
| ---- | ----------------------------------------------- |
| 0    | Aus                                             |
| 1    | An                                              |
| 2    | Site-Einstellung (LED-Einstellung der Site übernehmen) |

Andere Werte werden mit der Meldung „Ungültige LED-Einstellung.“ abgewiesen.

Beispiel:

```php
OMADA_SetLed(12345, 2);
```

---

```php
bool OMADA_Update(integer $InstanzID);
```

Liest alle Daten des Geräts sofort über die Omada IO vom Controller: Zustand, Funkbänder, Clients und die Gerätekonfiguration wie `OMADA_UpdateConfig`. Entspricht der Schaltfläche `Jetzt abfragen`. Andere Instanzen werden dabei nicht aktualisiert. Rückgabe `true` bei Erfolg.

Beispiel:

```php
OMADA_Update(12345);
```

```php
bool OMADA_UpdateConfig(integer $InstanzID);
```

Liest die Gerätekonfiguration (LED-Einstellung) sofort vom Controller, statt auf den nächsten Durchlauf (alle 300 Sekunden) zu warten.

Beispiel:

```php
OMADA_UpdateConfig(12345);
```

```php
string OMADA_CollectTestData(integer $InstanzID);
```

Sammelt die Rohdaten aller Endpunkte, die das Modul für dieses Gerät auswertet, und liefert sie anonymisiert als JSON in Form einer Data-URL (`data:application/json;base64,…`). MAC-Adressen, öffentliche IP-Adressen und IPv6-Adressen, die aus der MAC-Adresse gebildet sind, werden durch Platzhalter ersetzt, Seriennummern und Schlüssel entfernt; Adressen im LAN bleiben erhalten. Fehler einzelner Endpunkte stehen mit im Ergebnis. Der Knopf `Testdaten sammeln` bietet die Datei in der Konsole zum Download an.

```php
echo OMADA_CollectTestData(12345);
```

### Firmware-Update starten

```php
bool OMADA_StartFirmwareUpdate(integer $InstanzID);
```

Startet das Online-Update auf die neueste Firmware aus der Cloud des Herstellers. Das Gerät startet dabei neu und ist einige Minuten nicht erreichbar; der Verbindungszustand zeigt währenddessen `Firmware-Update`. Ob ein Update verfügbar ist, zeigt die Variable `Firmware-Update verfügbar`. Rückgabe `true`, wenn der Controller den Befehl angenommen hat (z. B. Fehler `Die Firmware ist bereits aktuell.`).

```php
OMADA_StartFirmwareUpdate(12345);
```


## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Bedienbar sind die Variablen `Ortung` und `LED`.

Zusätzlich bringt die Library eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor mit (Kategorie der Instanz):

- `Gerät neu starten`
- `Gerät orten` (an/aus)
- `Firmware-Update starten`
- `LED einstellen`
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
