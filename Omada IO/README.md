[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada IO <!-- omit in toc -->

Verbindung zum TP-Link Omada SDN Controller über dessen Open API. Alle anderen Instanzen der Library greifen über diese Instanz auf den Controller zu.

> [!WARNING]
> Die Library befindet sich in der Testphase (Version 0.90). Statusvariablen und Funktionen können sich bis zur Version 1.00 noch ändern.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
  - [Konfigurationsseite](#konfigurationsseite)
  - [Anmeldung am Controller](#anmeldung-am-controller)
  - [Status der Instanz](#status-der-instanz)
  - [Ereignisse per Syslog](#ereignisse-per-syslog)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
  - [Syslog einrichten](#syslog-einrichten)
  - [Syslog entfernen](#syslog-entfernen)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Anmeldung am Omada Controller per Client-ID und Secret (Client Credentials) oder per API-Key.
- Die Controller-Version wird automatisch gelesen, die Omada-ID mit dem Controller abgeglichen.
- Das Access Token wird bei Bedarf selbstständig erneuert.
- Zentrale, zyklische Abfrage aller Sites sowie der Geräte und Online-Clients je Site. Die Daten werden an die untergeordneten Instanzen (Site, Geräte, Clients) verteilt, diese fragen dafür nicht selbst ab.
- Weiterleitung aller Anfragen der untergeordneten Instanzen und des Konfigurators an den Controller.
- Empfang von Ereignissen des Controllers per Syslog (über einen UDP Socket als übergeordnete Instanz). Ein Ereignis wird an die untergeordneten Instanzen weitergegeben und löst nach 2 Sekunden eine zusätzliche Abfrage aus, so dass z. B. die Anwesenheit von Clients sofort aktualisiert wird.
- Einrichtung von Syslog am Controller per Knopfdruck.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Omada Software Controller oder Hardware Controller mit aktivierter Open API
- Ein Zugang für die Open API im Controller (siehe [Zur Integration von Geräten](../README.md#zur-integration-von-geräten) in der Haupt-README)
- Für den Empfang von Ereignissen per Syslog: ein UDP Socket als übergeordnete Instanz

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

Unter `Instanz hinzufügen` ist die Instanz `Omada IO` über den Hersteller `TP-Link` oder den Schnellfilter zu finden.  
Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen).

> [!TIP]
> Wird die Instanz über den [Omada Konfigurator](../Omada%20Configurator/) angelegt, entsteht die IO automatisch als übergeordnete Instanz.

Die Instanz ist ein Splitter. Als übergeordnete Instanz kann ein UDP Socket verbunden werden, er wird nur für den Empfang von Syslog-Meldungen benötigt. Die Open API funktioniert auch ohne übergeordnete Instanz.

### Konfigurationsseite

| Eigenschaft                                     | Name          | Typ     | Standardwert | Beschreibung                                                                                                   |
| ----------------------------------------------- | ------------- | ------- | ------------ | -------------------------------------------------------------------------------------------------------------- |
| Öffnen                                          | Open          | boolean | false        | Verbindung zum Controller aktivieren                                                                           |
| Adresse                                         | Host          | string  |              | Adresse des Controllers mit Protokoll und Port, z. B. `https://192.168.1.10:8043`                              |
| Omada-ID | OmadaId | string |  | Pflichtangabe. Omada-ID des Controllers (im Controller unter `Settings` > `Platform Integration` > `Open API`); die [Omada Discovery](../Omada%20Discovery/) trägt sie automatisch ein. Passt sie nicht zum Controller, meldet die Instanz einen Fehler. |
| SSL-Zertifikat prüfen                           | VerifySSL     | boolean | false        | Zertifikat des Controllers prüfen. Bei selbst signierten Zertifikaten (Standard des Controllers) ausgeschaltet lassen |
| Anmeldung                                       | AuthMode      | integer | 0            | `0` = Client-ID und Secret, `1` = API-Key (Controller ab 6.4)                                                  |
| Client-ID                                       | ClientId      | string  |              | Client-ID des Open-API-Zugangs (nur bei Anmeldung `0`)                                                         |
| Client-Secret                                   | ClientSecret  | string  |              | Client-Secret des Open-API-Zugangs (nur bei Anmeldung `0`)                                                     |
| API-Key                                         | ApiKey        | string  |              | API-Key des Controllers (nur bei Anmeldung `1`)                                                                |
| Aktualisierungsintervall                        | Interval      | integer | 30           | Intervall der zentralen Abfrage in Sekunden, `0` = aus                                                         |

Beispiel für die Einrichtung per Skript:

```php
IPS_SetProperty(12345, 'Host', 'https://192.168.1.10:8043');
IPS_SetProperty(12345, 'AuthMode', 0);
IPS_SetProperty(12345, 'ClientId', 'meine-client-id');
IPS_SetProperty(12345, 'ClientSecret', 'mein-client-secret');
IPS_SetProperty(12345, 'Open', true);
IPS_ApplyChanges(12345);
```

Nach erfolgreicher Verbindung zeigt der Aktionsbereich der Konfigurationsseite die Controller-Version und die Omada-ID an.

### Anmeldung am Controller

- **Client-ID und Secret:** Zugang im Controller unter `Settings` > `Platform Integration` > `Open API` anlegen (siehe Haupt-README). Die Instanz meldet sich mit diesen Daten an und erneuert das Access Token selbstständig vor dessen Ablauf.
- **API-Key:** Ab Controller 6.4 kann stattdessen ein API-Key verwendet werden. Beim Übernehmen prüft die Instanz den Schlüssel mit einer lesenden Abfrage.

Welche Funktionen über die Open API erlaubt sind, legt die Rolle des Zugangs im Controller fest. Fehlt eine Berechtigung, meldet der Controller den Fehler `-1007`.

> [!NOTE]
> Zugangsdaten und Tokens erscheinen nicht im Debug der Instanz.

### Status der Instanz

| Code | Status                                  | Bedeutung                                                                                                            |
| ---- | --------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| 102  | Verbunden                               | Anmeldung erfolgreich, die Abfragen laufen                                                                           |
| 104  | Schnittstelle geschlossen               | Eigenschaft `Öffnen` ist ausgeschaltet                                                                               |
| 106  | StandBy (Replikation)                   | Dieses System ist Slave einer Replikation im StandBy. Die Instanz meldet sich nicht am Controller an und sendet keine Anfragen |
| 201  | Controller nicht erreichbar             | Der Controller antwortet nicht oder liefert eine ungültige Antwort                                                   |
| 202  | Zugriff verweigert, Zugangsdaten prüfen | Der Controller lehnt die Zugangsdaten ab                                                                             |
| 203  | Konfiguration unvollständig             | Adresse fehlt bzw. beginnt nicht mit `http://` oder `https://`, die Omada-ID fehlt oder die Zugangsdaten der gewählten Anmeldung fehlen |
| 205  | Verbindung verloren                     | Eine bestehende Verbindung ist abgebrochen                                                                           |

Im Fehlerfall (201, 202, 205) versucht die Instanz alle 60 Sekunden bzw. im Aktualisierungsintervall, falls dieses länger ist, die Verbindung neu aufzubauen. Fehler zyklischer Abfragen werden bei jedem Auftreten im Log ausgegeben.  
Lehnt der Controller einzelne Anfragen ab (z. B. fehlende Berechtigung oder ein Gerät, das die Funktion nicht unterstützt), ändert das den Status nicht. Die Fehlermeldung samt Fehlercode des Controllers erhält der Aufrufer.

### Ereignisse per Syslog

> [!TIP]
> Syslog ist der empfohlene Weg, um Ereignisse des Controllers sofort zu erhalten.

Der Controller sendet seine Ereignisse (z. B. Client verbunden/getrennt) per Syslog an einen UDP Socket in Symcon. Die IO wertet nur Meldungen aus, deren Absender die IP-Adresse des Controllers ist.

1. Einen UDP Socket als übergeordnete Instanz der IO verbinden und öffnen. Als Port ist `5514` vorgesehen. Ab Symcon 8.2 schlägt die Konsole beim Anlegen der IO einen passend eingestellten UDP Socket vor.
2. Im Bereich `Syslog` der Konfigurationsseite wird das Ziel (eigene IP-Adresse in Richtung Controller und Port des UDP Sockets) angezeigt.
3. Mit `Syslog am Controller einrichten` wird das Remote-Logging für **alle** Sites des Controllers auf dieses Ziel eingestellt.

Der Bereich zeigt außerdem, wann zuletzt eine Syslog-Meldung vom Controller ankam (seit dem letzten Übernehmen der Einstellungen). Meldungen anderer Absender (z. B. Geräte mit eigenem Syslog) ignoriert die IO, die letzte davon erscheint mit Zeit und Absender.

Darunter zeigt eine Liste das aktuell am Controller eingetragene Remote-Logging jeder Site (nur bei verbundener Instanz): Ziel (Adresse:Port) und Zustand `Diese Instanz`, `Anderes Ziel` (gelb markiert) oder `Aus`.

Der Controller sendet nur Ereignisse, die unter `Protokolle` > `Protokolleinstellungen` > `Ereignisse` (Reiter System, Geräte, Endgeräte) in der Spalte `Aktivieren` eingeschaltet sind. Für die sofortige Anwesenheit der Clients müssen die Ereignisse der Endgeräte zum Verbinden und Trennen aktiv sein (`Client Online/Offline`, WLAN und LAN). Die Liste im Formular zeigt dazu je Site die Spalte `Client-Ereignisse`: `Aktiviert`, `Deaktiviert: …` (gelb markiert) oder `Unbekannt`, wenn der Zugang die Protokolleinstellungen nicht lesen darf.

> [!IMPORTANT]
> `Weitere Detailprotokolle` im Remote-Logging der Site ausgeschaltet lassen (die IO richtet es so ein). Sonst senden die Access Points mehrmals pro Sekunde Verbindungsprotokolle aller Clients, die die IO verwirft.

> [!NOTE]
> Eine Site kann nur ein Syslog-Ziel haben. Sind mehrere Symcon-Systeme mit demselben Controller verbunden, erhält nur das System die Ereignisse, das zuletzt `Syslog am Controller einrichten` ausgeführt hat.

`Syslog am Controller entfernen` schaltet das Remote-Logging aller Sites ab, die an diese Symcon-Adresse senden.

> [!NOTE]
> Replikation: Die IO merkt sich das zuletzt eingerichtete Syslog-Ziel. Wird ein Slave zum Master befördert (Status wechselt von StandBy auf Verbunden), stellt die IO alle Sites, die noch an dieses Ziel (den bisherigen Master) senden, auf die eigene Adresse um und vermerkt das im Log. Andere Ziele bleiben unverändert. Ist der Controller beim Befördern nicht erreichbar, holt die IO das Umstellen bei der nächsten erfolgreichen Verbindung nach.

> [!IMPORTANT]
> Die Einrichtung überschreibt eine bereits vorhandene Remote-Logging-Einstellung der Sites. Die zusätzlichen Verbindungsprotokolle der Geräte (`moreClientLog`) bleiben dabei ausgeschaltet, da sie mehrere Meldungen pro Sekunde erzeugen.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Die Instanz legt keine Statusvariablen an.

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat keine eigene Darstellung in der Kachel Visualisierung.

### WebFront Visualisierung

Die Instanz hat keine eigene Darstellung im WebFront.

## 7. PHP-Befehlsreferenz

Alle Funktionen geben bei einem Fehler `false` zurück und melden den Fehler (übersetzt, mit dem Fehlercode des Controllers in Klammern) an den Aufrufer. Bei Erfolg liefern sie einen Ergebnistext, der im Formular angezeigt wird.

### Syslog einrichten

```php
string|bool OMADA_SetupSyslog(integer $InstanzID);
```

Stellt das Remote-Logging aller Sites des Controllers auf die eigene IP-Adresse (in Richtung Controller) und den Port des UDP Sockets ein.  
Voraussetzung ist ein geöffneter UDP Socket als übergeordnete Instanz, sonst wird ein Fehler gemeldet.  
Rückgabe: Text mit Anzahl der Sites, Adresse und Port, z. B. `Syslog für 1 Site(s) eingerichtet: 192.168.1.20 Port 5514.`

Beispiel:

```php
$Result = OMADA_SetupSyslog(12345);
if ($Result !== false) {
    echo $Result;
}
```

### Syslog entfernen

```php
string|bool OMADA_RemoveSyslog(integer $InstanzID);
```

Schaltet das Remote-Logging aller Sites ab, die an die eigene IP-Adresse senden. Sites mit anderem Ziel bleiben unverändert.  
Rückgabe: Text mit der Anzahl der abgeschalteten Sites, z. B. `Syslog für 1 Site(s) deaktiviert.`

Beispiel:

```php
echo OMADA_RemoveSyslog(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Die Omada IO hat keine Statusvariablen und keine eigenen Aktionen.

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
