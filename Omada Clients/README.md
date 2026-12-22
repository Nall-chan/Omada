[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Clients <!-- omit in toc -->

Instanz für die Clients einer Site des Omada Controllers: Anzahl der verbundenen Clients, Anwesenheit ausgewählter Clients sowie Sperren, Entsperren und Neu verbinden von Clients.

> [!WARNING]
> Die Library befindet sich in der Testphase (Version 0.90). Statusvariablen und Funktionen können sich bis zur Version 1.00 noch ändern.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
  - [Konfigurationsseite](#konfigurationsseite)
  - [Anwesenheit einrichten](#anwesenheit-einrichten)
  - [Instanzstatus](#instanzstatus)
- [5. Statusvariablen](#5-statusvariablen)
  - [Zähler](#zähler)
  - [Anwesenheit](#anwesenheit)
  - [Details](#details)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
  - [Client sperren](#client-sperren)
  - [Client entsperren](#client-entsperren)
  - [Client neu verbinden](#client-neu-verbinden)
  - [Gesperrte Clients lesen](#gesperrte-clients-lesen)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Eine Instanz je Site des Controllers.
- Zähler der verbundenen Clients: gesamt, WLAN, LAN und Gäste.
- Anwesenheit ausgewählter Clients als eigene Statusvariable (anwesend/abwesend).
- Clients sperren, entsperren und (WLAN-Clients) neu verbinden.
- Eigene Kachel mit Zählern, Anwesenheit, Liste der verbundenen Clients, Filtern, Schnellsuche und Bedienung.

Die Instanz fragt den Controller nicht selbst zyklisch ab. Die Liste der verbundenen Clients liefert die [Omada IO](../Omada%20IO/) bei jedem ihrer Abfragezyklen. Meldet der Controller per Syslog, dass ein Client online gegangen ist, wird die Anwesenheit sofort gesetzt. Nur die Liste der gesperrten Clients liest die Instanz selbst (alle 300 Sekunden).

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eine eingerichtete und verbundene [Omada IO](../Omada%20IO/)
- Für die sofortige Erkennung „Client ist anwesend“: Syslog an der Omada IO eingerichtet (siehe Dokumentation der [Omada IO](../Omada%20IO/)). Ohne Syslog wird die Anwesenheit nur im Abfragezyklus der Omada IO aktualisiert.

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

> [!TIP]
> Die Instanz am einfachsten über den [Omada Konfigurator](../Omada%20Configurator/) anlegen. Er trägt die Site-ID ein und verbindet die Instanz mit der Omada IO.

Manuell kann die Instanz unter `Instanz hinzufügen` über den Hersteller `TP-Link` oder den Schnellfilter `Omada Clients` gefunden werden. Danach muss sie mit der Omada IO verbunden und die Site-ID eingetragen werden.  
Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen).

### Konfigurationsseite

| Eigenschaft | Name      | Typ    | Standardwert | Beschreibung                                                                                                     |
| ----------- | --------- | ------ | ------------ | ---------------------------------------------------------------------------------------------------------------- |
| Site-ID     | `SiteId`  | string | `''`         | ID der Site im Omada Controller (wird vom Konfigurator eingetragen). Leer = Instanz inaktiv.                     |
| Anwesenheit | `Tracked` | string | `[]`         | Liste der Clients mit Haken für die Anwesenheit (JSON, siehe [Anwesenheit einrichten](#anwesenheit-einrichten)). |
| Details der markierten Clients als Variablen | `ClientDetails` | boolean | `false` | Legt je markiertem Client drei weitere Variablen an (siehe [Details](#details)). |

### Anwesenheit einrichten

Die Liste `Anwesenheit` zeigt alle dem Controller bekannten Clients der Site, auch die gerade nicht verbundenen. Die Spalten:

| Spalte           | Bedeutung                                                                                                                                  |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| Anwesenheit      | Haken setzen, damit für diesen Client eine Statusvariable für die Anwesenheit angelegt wird.                                               |
| Name             | Name des Clients im Controller. Er wird beim Anlegen als Name der Statusvariable verwendet.                                                |
| MAC-Adresse      | MAC-Adresse des Clients.                                                                                                                   |
| Hersteller / Typ | Hersteller und Gerätetyp, soweit der Controller sie kennt.                                                                                 |
| Verbindung       | `WLAN <Access Point>`, `LAN <Switch>`, `Offline` oder `Dem Controller nicht bekannt` (Client ist markiert, aber nicht mehr im Controller). |

Ältere Controller-Versionen kennen die Abfrage aller bekannten Clients nicht (Fehler -1600). Die Liste zeigt dann die Clients, die gerade online sind, und die übrigen bekannten Clients ohne Hersteller und Verbindung. Liefert der Controller auch diese nicht, enthält die Liste nur die Online-Clients, und ein Hinweis darunter weist darauf hin.

Markierte Clients stehen oben in der Liste. Nach dem Übernehmen legt die Instanz für jeden markierten Client eine Statusvariable an.

> [!NOTE]
> Die Liste aller bekannten Clients und die Liste der gesperrten Clients liest die Instanz per `POST` mit `api-version` `v2`. Ältere Controller-Versionen kennen diese Abfrage nicht (Fehler -1600). Die Instanz merkt sich das, fragt beide Listen nicht mehr ab und meldet es nur im Debug. Die Liste `Anwesenheit` zeigt dann nur die bereits markierten Clients, und die Kachel zeigt keine gesperrten Clients. Nach dem Übernehmen der Einstellungen oder einem Neustart von Symcon versucht die Instanz es erneut, z. B. nach einem Update des Controllers.

> [!WARNING]
> Wird der Haken bei einem Client entfernt, löscht die Instanz beim Übernehmen dessen Anwesenheitsvariable. Archivdaten dieser Variable und Verweise darauf (z. B. in Ereignissen, Skripten oder Visualisierungen) gehen dabei verloren. Ein erneutes Setzen des Hakens legt eine neue Variable an.

In der Eigenschaft `Tracked` werden je Zeile die Felder `Track` (Haken), `Name` und `MAC` gespeichert. Das Setzen per Skript ersetzt die komplette Liste. Clients, die dabei fehlen oder keinen Haken haben, verlieren ihre Anwesenheitsvariable:

```php
IPS_SetProperty(12345, 'Tracked', json_encode([
    ['Track' => true, 'Name' => 'Handy', 'MAC' => 'AA-BB-CC-DD-EE-FF'],
    ['Track' => true, 'Name' => 'Tablet', 'MAC' => '11-22-33-44-55-66']
]));
IPS_ApplyChanges(12345);
```

Enthält die Liste eine Zeile ohne gültige MAC-Adresse, löscht die Instanz keine Anwesenheitsvariablen.

### Instanzstatus

| Code | Bedeutung                         |
| ---- | --------------------------------- |
| 102  | Aktiv                             |
| 104  | Inaktiv (keine Site-ID angegeben) |

Fehler bei Anfragen an den Controller ändern den Status nicht, sie werden an den Aufrufer gemeldet.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt.

### Zähler

| Ident      | Name           | Typ     | Beschreibung                                               |
| ---------- | -------------- | ------- | ---------------------------------------------------------- |
| `Online`   | Clients online | integer | Anzahl aller verbundenen Clients der Site.                 |
| `Wireless` | WLAN-Clients   | integer | Anzahl der per WLAN verbundenen Clients.                   |
| `Wired`    | LAN-Clients    | integer | Anzahl der per LAN verbundenen Clients.                    |
| `Guests`   | Gäste          | integer | Anzahl der verbundenen Clients im Gastnetz (WLAN und LAN). |

Die Zähler werden bei jedem Abfragezyklus der Omada IO aktualisiert.

### Anwesenheit

| Ident           | Name             | Typ     | Beschreibung                                         |
| --------------- | ---------------- | ------- | ---------------------------------------------------- |
| `Presence<MAC>` | Name des Clients | boolean | `true` = Anwesend (grün), `false` = Abwesend (grau). |

Je markiertem Client eine Variable. Der Ident besteht aus `Presence` und der MAC-Adresse ohne Trennzeichen, z. B. `PresenceAABBCCDDEEFF`. Der Name der Variable wird nur beim Anlegen gesetzt und gehört danach dem Nutzer.

Ablauf der Aktualisierung:

- **Anwesend:** sofort, sobald der Controller per Syslog meldet, dass der Client online gegangen ist; sonst beim nächsten Abfragezyklus der Omada IO.
- **Abwesend:** über die Abfrage, die die Omada IO etwa 2 Sekunden nach einem Ereignis des Controllers startet, bzw. beim nächsten Abfragezyklus. Die Meldung „offline“ allein setzt die Anwesenheit nicht zurück, da ein WLAN-Client beim Wechsel des Access Points (Roaming) kurz als getrennt gemeldet wird.

### Details

Mit der Eigenschaft `ClientDetails` legt die Instanz je markiertem Client zusätzlich an:

| Name | Ident | Typ | Beschreibung |
| --- | --- | --- | --- |
| \<Name\>: verbunden mit | `ClientConnection<MAC>` | string | WLAN: `AP · SSID · Band`, LAN: `Switch · Port n`; `Offline`, solange der Client nicht verbunden ist. |
| \<Name\>: Signal | `ClientSignal<MAC>` | integer | Empfangsstärke in dBm (nur WLAN). |
| \<Name\>: online seit | `ClientOnlineSince<MAC>` | integer | Zeitpunkt der aktuellen Verbindung. |

Die Werte kommen aus derselben Client-Liste wie die Anwesenheit, zusätzliche Abfragen am Controller entstehen nicht. Signal und Zeitpunkt behalten ihren letzten Wert, solange der Client offline ist. Abwählen der Option oder des Clients löscht seine Detail-Variablen.

## 6. Visualisierung

### Kachel Visualisierung

![Kachel 7 × 4](imgs/tile_instance_7x4.png)

![Kachel 3 × 2](imgs/tile_instance_3x2.png)

![Kachel 1 × 1](imgs/tile_instance_1x1.png)

![Darstellung Liste](imgs/tile_list.png)

Die Instanz bringt eine eigene Kachel mit. Der Inhalt passt sich der Größe der Kachel an:

- **Klein:** nur die Anzahl der verbundenen Clients.
- **Mittel:** Zähler (gesamt, WLAN, LAN), die Anwesenheit der markierten Clients als farbige Marken sowie die Liste aller verbundenen Clients.
- **Groß (und maximiert):** links die Anzahl der verbundenen Clients, darunter die Zähler `WLAN`, `LAN`, `Gast` und `Gesperrt` sowie die Anwesenheit der markierten Clients. Rechts die Liste mit den Filtern `Clients online` (alle), `WLAN`, `LAN` und `Gesperrt` (nur, wenn es gesperrte Clients gibt), einem Suchfeld und der Bedienung je Client. Ein Klick auf einen Zähler links setzt denselben Filter.

Je Client zeigt die Liste den Namen (Gäste gekennzeichnet), bei WLAN-Clients Access Point, Band, SSID und Signalstärke, bei LAN-Clients Switch und Port, sowie die Verbindungsdauer.

Das Suchfeld filtert die Liste nach Name, MAC-Adresse, Access Point bzw. Switch und SSID. Der gewählte Filter wird im Browser gemerkt, der Suchtext nicht.

Bedienung (jeweils mit Sicherheitsabfrage):

- **Neu verbinden** (nur WLAN-Clients): Der Client wird getrennt und verbindet sich neu.
- **Sperren:** Der Client erhält keinen Zugang mehr zum Netz.
- **Entsperren:** im Filter `Gesperrt` je gesperrtem Client.

> [!NOTE]
> Clients, die der Controller nicht sperren lässt, erhalten keinen Knopf zum Sperren. Im Test waren das alle LAN-Clients; die Freigabe kommt vom Controller und lässt sich in der Instanz nicht ändern.

### WebFront Visualisierung

![WebFront](imgs/webfront.png)

Das klassische WebFront zeigt die eigene Kachel nicht an, sondern nur die Statusvariablen. Sperren, Entsperren und Neu verbinden sind dort nur über die [PHP-Befehle](#7-php-befehlsreferenz) möglich. Die Symbole der Statusvariablen sind Font-Awesome-Symbole und werden im klassischen WebFront nicht angezeigt.

## 7. PHP-Befehlsreferenz

Alle Funktionen geben bei Erfolg `true` zurück. Bei einem Fehler (z. B. keine Site-ID, ungültige MAC-Adresse, Controller nicht erreichbar oder Ablehnung durch den Controller) wird die Fehlermeldung an den Aufrufer ausgegeben und die Funktion liefert `false`.

Die MAC-Adresse eines Clients steht in der Spalte `MAC-Adresse` der Liste `Anwesenheit` auf der Konfigurationsseite und in der Client-Liste des Controllers. Erwartet werden 12 Hex-Ziffern; Trennzeichen sowie Groß- und Kleinschreibung sind egal (`AA-BB-CC-DD-EE-FF`, `aa:bb:cc:dd:ee:ff` und `AABBCCDDEEFF` sind gleichwertig).

### Client sperren

```php
bool OMADA_BlockClient(integer $InstanzID, string $Mac);
```

Sperrt den Client mit der MAC-Adresse `$Mac`. Er erhält danach keinen Zugang mehr zum Netz. Anschließend wird die Liste der gesperrten Clients neu gelesen.

Beispiel:

```php
OMADA_BlockClient(12345, 'AA-BB-CC-DD-EE-FF');
```

### Client entsperren

```php
bool OMADA_UnblockClient(integer $InstanzID, string $Mac);
```

Hebt die Sperre des Clients mit der MAC-Adresse `$Mac` auf. Anschließend wird die Liste der gesperrten Clients neu gelesen.

Beispiel:

```php
OMADA_UnblockClient(12345, 'AA-BB-CC-DD-EE-FF');
```

### Client neu verbinden

```php
bool OMADA_ReconnectClient(integer $InstanzID, string $Mac);
```

Trennt den WLAN-Client mit der MAC-Adresse `$Mac`, damit er sich neu verbindet.

Beispiel:

```php
OMADA_ReconnectClient(12345, 'AA-BB-CC-DD-EE-FF');
```

### Gesperrte Clients lesen

```php
bool OMADA_UpdateBlockedClients(integer $InstanzID);
```

Liest die Liste der gesperrten Clients der Site für die Kachel neu ein. Die Instanz ruft die Funktion selbst kurz nach dem Übernehmen der Einstellungen und danach alle 300 Sekunden auf; ein manueller Aufruf ist nur nötig, wenn Clients direkt im Controller gesperrt oder entsperrt wurden und die Kachel sofort aktualisiert werden soll. Die Liste selbst wird nicht zurückgegeben.

Beispiel:

```php
OMADA_UpdateBlockedClients(12345);
```

### Testdaten sammeln

```php
string OMADA_CollectTestData(integer $InstanzID);
```

Sammelt die Rohdaten der Client-Abfragen (verbundene, alle bekannten und gesperrte Clients, je Liste die ersten 50) und liefert sie anonymisiert als JSON in Form einer Data-URL (`data:application/json;base64,…`), zusammen mit der Symcon-Version. MAC-Adressen und öffentliche IP-Adressen werden durch Platzhalter ersetzt; Adressen im LAN und die Namen der Clients bleiben erhalten. Fehler einzelner Abfragen stehen mit im Ergebnis. Der Knopf `Testdaten sammeln` auf der Konfigurationsseite bietet die Datei zum Download an.

Beispiel:

```php
echo OMADA_CollectTestData(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Die Statusvariablen dieser Instanz sind nicht bedienbar. Sperren, Entsperren und Neu verbinden stehen über die Kachel und die [PHP-Befehle](#7-php-befehlsreferenz) zur Verfügung.

Zusätzlich bringt die Library eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor mit (Kategorie der Instanz):

- `Client sperren, entsperren oder neu verbinden` (MAC, Befehl)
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
