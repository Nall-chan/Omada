[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Site <!-- omit in toc -->

Instanz für eine Site des Omada Controllers: Übersicht über die Geräte der Site, Alarme, letztes Ereignis, Schalter je WLAN (SSID) und eine Kachel mit der Netzwerk-Topologie.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
  - [Gesundheit](#gesundheit)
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

- Übersicht der Site: verbundene, getrennte und isolierte Access Points, verbundene und getrennte Switches (Gateways nur, wenn die Site ein Gateway hat), freie Switch-Ports und PoE-Leistung der Site.
- Alarme der Site:
  - Anzahl der **ungelösten** Alarme (der letzten 30 Tage).
  - Anzahl der Alarme der letzten 24 Stunden sowie Text und Zeitpunkt des letzten Alarms.
- Letztes Ereignis, das die [Omada IO](../Omada%20IO/) per Syslog vom Controller empfangen hat, mit Zeitpunkt.
- Je WLAN (SSID) der Site ein Schalter zum Ein- und Ausschalten.
- In Texten von Alarmen und Ereignissen werden die MAC-Adressen von Geräten und Clients durch deren Namen ersetzt, sofern der Controller einen Namen kennt.
- Eigene Kachel für die Kachel-Visualisierung mit der Topologie der Site als Baum, Alarmfenster und SSID-Schaltern.
- Abfrage per eigenem Timer im eingestellten Intervall und zusätzlich 2 Sekunden nach jedem Ereignis, das die Omada IO per Syslog empfängt.
- Ist die Topologie des Controllers unvollständig (fehlende Verbindungen zwischen Geräten), fordert die Instanz beim Controller einen Neuaufbau der Topologie an (höchstens alle 5 Minuten) und fragt 15 Sekunden später erneut ab.

> [!NOTE]
> SSIDs und Topologie liest die Instanz mit `api-version` `v2`. Ältere Controller-Versionen kennen diese Abfragen teilweise nicht (Fehler -1600). Die Instanz merkt sich das, überspringt die betroffene Abfrage und meldet es nur im Debug; die übrigen Werte werden weiter abgefragt. Ohne SSID-Abfrage gibt es keine WLAN-Schalter, ohne Topologie zeigt die Kachel keinen Baum. Nach dem Übernehmen der Einstellungen oder einem Neustart von Symcon versucht die Instanz es erneut.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eingerichtete und verbundene [Omada IO](../Omada%20IO/)
- Für die Kachel: Kachel-Visualisierung ab Symcon 8.1, maximierte Darstellung der Kachel erst ab Symcon 9.1

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

> [!TIP]
> Die Instanz wird am einfachsten über den [Omada Konfigurator](../Omada%20Configurator/) angelegt. Dieser trägt die Site-ID ein und verbindet die Instanz mit der Omada IO.

Alternativ kann das Modul `Omada Site` unter `Instanz hinzufügen` über den Schnellfilter oder den Hersteller `TP-Link` gefunden werden. Die Instanz muss anschließend mit einer [Omada IO](../Omada%20IO/) verbunden werden.  
Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen).

**Konfigurationsseite:**

| Eigenschaft                | Name       | Typ     | Standardwert | Beschreibung                                                                                   |
| -------------------------- | ---------- | ------- | ------------ | ---------------------------------------------------------------------------------------------- |
| Site-ID                    | `SiteId`   | string  | (leer)       | ID der Site im Omada Controller. Ohne Site-ID ist die Instanz inaktiv und fragt nichts ab.     |
| Aktualisierungsintervall   | `Interval` | integer | `60`         | Abstand der Abfragen in Sekunden (mindestens 10).                                              |

Die Site-ID ist die interne ID der Site im Controller, nicht ihr Name. Sie wird vom Konfigurator eingetragen.

Beispiel:

```php
IPS_SetProperty(12345, 'Interval', 120);
IPS_ApplyChanges(12345);
```

Die erste Abfrage erfolgt 2 Sekunden nach dem Übernehmen der Einstellungen.

Die Schaltfläche **Jetzt aktualisieren** im Aktionsbereich ruft [`OMADA_UpdateSite`](#7-php-befehlsreferenz) auf.  
Die Schaltfläche **Testdaten sammeln** stellt die anonymisierten Rohdaten der Site als JSON-Datei zum Download bereit, z. B. für Fehlermeldungen im Forum ([`OMADA_CollectTestData`](#7-php-befehlsreferenz)).

**Status der Instanz:**

| Status | Bedeutung                     |
| ------ | ----------------------------- |
| 102    | Aktiv                         |
| 104    | Inaktiv (keine Site-ID)       |

Fehler bei den Abfragen (z. B. Controller nicht erreichbar) ändern den Status nicht. Sie werden bei jeder Abfrage gemeldet und erscheinen bei der zyklischen Abfrage im Log.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt, sobald der Controller den jeweiligen Wert liefert. Werte, die der Controller nicht meldet, erzeugen keine Variable. Die Variablen der Gateways entstehen nur, wenn die Site mindestens ein Gateway hat.

| Name                           | Ident                     | Typ     | Beschreibung                                                                                                   |
| ------------------------------ | ------------------------- | ------- | -------------------------------------------------------------------------------------------------------------- |
| Access Points verbunden        | `ApsConnected`            | integer | Anzahl der verbundenen Access Points.                                                                          |
| Access Points getrennt         | `ApsDisconnected`         | integer | Anzahl der getrennten Access Points (ab 1 rot).                                                                |
| Access Points isoliert         | `ApsIsolated`             | integer | Anzahl der isolierten Access Points (ab 1 orange).                                                             |
| Switches verbunden             | `SwitchesConnected`       | integer | Anzahl der verbundenen Switches.                                                                               |
| Switches getrennt              | `SwitchesDisconnected`    | integer | Anzahl der getrennten Switches (ab 1 rot).                                                                     |
| Gateways verbunden             | `GatewaysConnected`       | integer | Anzahl der verbundenen Gateways. Nur bei vorhandenem Gateway.                                                  |
| Gateways getrennt              | `GatewaysDisconnected`    | integer | Anzahl der getrennten Gateways (ab 1 rot). Nur bei vorhandenem Gateway.                                        |
| Freie Switch-Ports             | `FreePorts`               | integer | Anzahl der freien Ports aller Switches der Site.                                                               |
| PoE-Leistung                   | `PoePower`                | float   | Leistungsaufnahme aller PoE-Ports der Site in W.                                                               |
| Ungelöste Alarme               | `AlertsUnresolved`        | integer | Anzahl der ungelösten Alarme der letzten 30 Tage (ab 1 rot).                                                   |
| Alarme (24 h)                  | `Alerts`                  | integer | Anzahl aller Alarme der letzten 24 Stunden, gelöst und ungelöst (ab 1 orange).                                 |
| Letzter Alarm                  | `LastAlert`               | string  | Text des letzten Alarms der letzten 24 Stunden.                                                                |
| Zeitpunkt letzter Alarm        | `LastAlertTime`           | integer | Zeitpunkt des letzten Alarms (Datum/Uhrzeit).                                                                  |
| Letztes Ereignis               | `LastEvent`               | string  | Text des letzten Ereignisses, das die Omada IO per Syslog für diese Site empfangen hat.           |
| Zeitpunkt letztes Ereignis     | `LastEventTime`           | integer | Zeitpunkt des letzten Ereignisses (Datum/Uhrzeit).                                                             |
| WLAN *SSID-Name*               | `Ssid` + ID der SSID      | boolean | Je SSID der Site ein Schalter: an = WLAN ausgestrahlt, aus = WLAN abgeschaltet. Bedienbar.                     |

Die Texte der Alarme kommen vom Controller und sind englisch. Die Instanz ersetzt darin nur die MAC-Adressen von Geräten und Clients durch deren Namen. Gelöste Alarme setzt der Controller selbst auf gelöst, z. B. ein Alarm „disconnected“, sobald das Gerät wieder verbunden ist.

Die Schalter der SSIDs werden nach den übrigen Variablen in der Reihenfolge einsortiert, in der der Controller die SSIDs liefert. Der Name der Variable wird beim Anlegen aus dem Namen der SSID gebildet und danach nicht mehr verändert.

### Gesundheit

| Name | Ident | Typ | Beschreibung |
| --- | --- | --- | --- |
| Netzwerk-Gesundheit | `HealthSite` | integer | Gesundheitsfaktor der Site (0–100), derselbe Wert wie „Gesundheitsfaktor“ in den Insights des Controllers. |
| Geräte-Gesundheit | `HealthDevices` | integer | Gesundheitsfaktor der Geräte |
| Client-Gesundheit | `HealthClients` | integer | Gesundheitsfaktor der Clients |
| WLAN-Gesundheit | `HealthWifi` | integer | Gesundheitsfaktor des WLAN |
| WAN-Gesundheit | `HealthWan` | integer | Gesundheitsfaktor des WAN (nur mit Gateway) |

Die Werte beziehen sich auf die letzten 24 Stunden und werden höchstens alle 5 Minuten abgefragt. Farben: rot unter 60, orange unter 80, sonst grün. Bewertet der Controller einen Bereich nicht, entsteht keine Variable.

## 6. Visualisierung

### Kachel Visualisierung

![Kachel 7 × 4](imgs/tile_instance_7x4.png)

![Kachel 3 × 2](imgs/tile_instance_3x2.png)

![Kachel 1 × 1](imgs/tile_instance_1x1.png)

![Darstellung Liste](imgs/tile_list.png)

Die Instanz bringt eine eigene HTML-Kachel mit. Sie zeigt die Topologie der Site als Baum von oben nach unten:

- Jedes Gerät (Gateway, Switch, Access Point, Controller und vom Controller erkannte Fremdgeräte) erscheint als Knoten mit Symbol und Namen. Der Rahmen des Symbols zeigt den Zustand des Geräts:
  - grün: verbunden
  - gelb: Heartbeat ausgeblieben, isoliert, Neustart oder Firmware-Update
  - rot: getrennt
  - neutral: ausstehend, wird eingerichtet oder Zustand unbekannt
- Fremdgeräte (z. B. nicht verwaltete Switches) haben einen gestrichelten Rahmen.
- An den Verbindungslinien stehen, soweit der Controller sie liefert, der Port des übergeordneten Geräts und die Verbindungsgeschwindigkeit.
- Drahtlose Verbindungen (Mesh) werden gestrichelt gezeichnet.
- Getrennte Geräte lässt der Controller in seiner Topologie weg. Die Kachel ergänzt sie aus der Geräteliste als roten Knoten ohne Verbindungslinie (Hinweis „Nicht in der Topologie“).
- Der Zustand der Geräte wird bei jeder Abfrage der Omada IO sofort nachgeführt, die Topologie selbst mit der Abfrage der Site.
- Fährt man mit der Maus über einen Knoten, zeigt die Kachel Modell, Zustand und Anzahl der Clients.

> [!NOTE]
> Die gestrichelte Darstellung von Mesh-Verbindungen ist nicht live getestet, da keine Mesh-Access-Points zur Verfügung standen.

Die Kachel passt ihren Inhalt an die Größe an:

| Größenstufe                          | Inhalt                                                                                                                                       |
| ------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Klein (unter 250 × 160 Pixel)        | Anzahl der verbundenen Geräte (z. B. 3/4) und der Clients.                                                                                   |
| Kompakt                              | Kopfzeile mit verbundenen Geräten, Clients und Alarm-Kennzeichen, darunter die Topologie ohne Beschriftung der Linien.                       |
| Breit (ab 560 × 300 Pixel)           | Zusätzlich Port und Geschwindigkeit an den Linien, Clients und WLAN-Kanäle unter den Knoten, SSID-Schalter und der letzte Alarm.             |
| Groß (ab 880 × 520 Pixel)            | Wie Breit mit mehr Platz für die Topologie.                                                                                                  |

Das Alarm-Kennzeichen in der Kopfzeile zeigt die Anzahl der ungelösten Alarme in Rot. Gibt es keine ungelösten Alarme, zeigt es grau die Anzahl der Alarme der letzten 24 Stunden; ohne Alarme entfällt es. Ein Klick auf das Kennzeichen oder auf die Zeile mit dem letzten Alarm öffnet das Alarmfenster mit den ungelösten Alarmen und getrennt davon den gelösten Alarmen der letzten 24 Stunden (je bis zu 20 Einträge).

Die SSID-Schalter (ab Größenstufe Breit) schalten das jeweilige WLAN nach einer Sicherheitsabfrage ein oder aus. Die Kachel führt die Aktion der Variable aus, also auch eine eigene Aktion, die dort hinterlegt ist. Ist die Aktion der Variable deaktiviert, ist auch der Schalter in der Kachel gesperrt.

Die Kopfzeile zeigt zusätzlich die Netzwerk-Gesundheit als farbiges Kennzeichen; ein Klick darauf öffnet ein Fenster mit allen Gesundheitsfaktoren.

### WebFront Visualisierung

![WebFront](imgs/webfront.png)

Im klassischen WebFront werden nur die Statusvariablen angezeigt, die Kachel steht dort nicht zur Verfügung. Die SSID-Schalter sind bedienbar.

> [!NOTE]
> Die Statusvariablen nutzen Font-Awesome-Symbole. Diese werden im klassischen WebFront nicht angezeigt.

## 7. PHP-Befehlsreferenz

```php
bool OMADA_UpdateSite(integer $InstanzID);
```

Fragt Übersicht, Alarme, SSIDs und Topologie der Site sofort beim Controller ab und aktualisiert Statusvariablen und Kachel. Der Timer der Instanz beginnt danach neu mit dem eingestellten Intervall.  
Rückgabe `true`, wenn alle Abfragen erfolgreich waren. Bei einem Fehler wird die Fehlermeldung ausgegeben, die weiteren Abfragen entfallen und die Funktion liefert `false`.

Beispiel:

```php
OMADA_UpdateSite(12345);
```

```php
bool OMADA_SetSsidEnabled(integer $InstanzID, string $SsidId, bool $Enable);
```

Schaltet eine SSID der Site ein (`true`) oder aus (`false`).  
`$SsidId` ist die ID der SSID im Controller, nicht ihr Name. Sie steht im Ident der zugehörigen Statusvariable hinter dem Präfix `Ssid` (Ident `Ssid0123456789abcdef01234567` → ID `0123456789abcdef01234567`). Erlaubt sind nur Buchstaben und Ziffern.  
Rückgabe `true`, wenn der Controller die Änderung angenommen hat; die Statusvariable wird dann sofort nachgeführt. Bei einem Fehler wird die Fehlermeldung ausgegeben und die Funktion liefert `false`.

Beispiel (ID nur als Muster, die echte ID aus dem Ident der Variable übernehmen):

```php
OMADA_SetSsidEnabled(12345, '0123456789abcdef01234567', false);
```

```php
string OMADA_CollectTestData(integer $InstanzID);
```

Sammelt die Rohdaten aller Abfragen der Site (Übersicht, Alarme, SSIDs, Topologie, Gesundheit) und liefert sie anonymisiert als JSON in Form einer Data-URL (`data:application/json;base64,…`), zusammen mit der Symcon-Version. MAC-Adressen, öffentliche IP-Adressen und IPv6-Adressen, die aus der MAC-Adresse gebildet sind, werden durch Platzhalter ersetzt, Seriennummern und Schlüssel entfernt; Adressen im LAN bleiben erhalten. Fehler einzelner Abfragen stehen mit im Ergebnis. Ohne Site-ID wird eine Fehlermeldung ausgegeben und die Funktion liefert `false`.

Beispiel:

```php
echo OMADA_CollectTestData(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Bedienbar sind die Schalter der SSIDs (`WLAN <SSID-Name>`).

Zusätzlich bringt die Library eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor mit (Kategorie der Instanz):

- `WLAN (SSID) schalten` (Auswahl der SSID, an/aus)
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
