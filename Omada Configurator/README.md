[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Konfigurator <!-- omit in toc -->

Listet die Sites, Geräte und Clients eines TP-Link Omada Controllers auf und legt die passenden Instanzen in Symcon an.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
  - [Konfigurationsseite](#konfigurationsseite)
  - [Spalten der Liste](#spalten-der-liste)
  - [Zuordnung vorhandener Instanzen](#zuordnung-vorhandener-instanzen)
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

- Liest beim Öffnen der Konfigurationsseite über die [Omada IO](../Omada%20IO/) alle Sites des Controllers sowie je Site die Geräteliste.
- Zeigt die Einträge als Baum an: Site → Geräte und Clients der Site.
- Legt auf Wunsch die passenden Instanzen an:
  - [Omada Site](../Omada%20Site/) für jede Site,
  - [Omada AP](../Omada%20AP/) für Access Points,
  - [Omada Switch](../Omada%20Switch/) für Switches,
  - [Omada Agile Series Switch](../Omada%20Switch%20ES/) für Switches der Agile Series (der Controller kennzeichnet sie in der Geräteliste mit dem Subtyp `es`),
  - [Omada Gateway](../Omada%20Gateway/) für Gateways,
  - [Omada Clients](../Omada%20Clients/) einmal je Site.
- Ordnet bereits vorhandene Instanzen derselben Omada IO automatisch ihrer Zeile zu.
- Zeigt Instanzen an, deren Gerät oder Site der Controller nicht (mehr) kennt, damit sie gelöscht werden können.

> [!NOTE]
> Gerätetypen ohne eigenes Modul (z. B. OLT) werden nur angezeigt und können nicht angelegt werden.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eine eingerichtete und verbundene [Omada IO](../Omada%20IO/)

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

Unter `Instanz hinzufügen` ist das Modul `Omada Konfigurator` über den Schnellfilter oder beim Hersteller `TP-Link` zu finden.  
Weitere Informationen zum Hinzufügen von Instanzen finden sich in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen).

Der Konfigurator wird mit einer Omada IO verbunden. Er listet nur die Sites und Geräte des Controllers dieser IO und berücksichtigt nur Instanzen, die an derselben IO hängen.

> [!TIP]
> Alle Instanzen der Library über den Konfigurator anlegen. Er trägt Site-ID und MAC-Adresse selbst ein und verbindet die Instanzen mit der richtigen Omada IO.

### Konfigurationsseite

Der Konfigurator hat keine Eigenschaften. Die Konfigurationsseite besteht nur aus der Liste der Sites, Geräte und Clients.

Ist die Omada IO nicht verbunden oder nicht aktiv, oder liefert der Controller einen Fehler, erscheint beim Öffnen der Konfigurationsseite ein Hinweisfenster mit der Fehlermeldung; die Liste bleibt dann leer bzw. unvollständig.

### Spalten der Liste

| Spalte            | Inhalt                                                                                                         |
| ----------------- | -------------------------------------------------------------------------------------------------------------- |
| Name              | Name der Site bzw. des Geräts im Controller. Ist bereits eine Instanz zugeordnet, deren Name in Symcon.        |
| Typ               | `Site`, `Access Point`, `Switch`, `Gateway`, `OLT` oder `Clients`                                              |
| Modell            | Modell des Geräts laut Controller                                                                              |
| Region / IP / MAC | Bei Sites die Region, bei Geräten IP-Adresse und MAC-Adresse                                                   |
| Zustand           | Verbindungszustand des Geräts (siehe unten), bei nicht mehr vorhandenen Geräten `Am Controller nicht gefunden` |

Mögliche Zustände eines Geräts:

| Zustand                | Bedeutung                                                      |
| ---------------------- | -------------------------------------------------------------- |
| Getrennt               | Gerät ist nicht mit dem Controller verbunden                   |
| Verbunden              | Gerät ist verbunden und betriebsbereit                         |
| Ausstehend             | Gerät wartet auf die Übernahme (Adoption) durch den Controller |
| Heartbeat ausgeblieben | Controller hat vom Gerät keine Lebenszeichen mehr erhalten     |
| Isoliert               | Gerät hat keine Verbindung zum Netzwerk (z. B. Uplink fehlt)   |
| Neustart               | Gerät startet neu                                              |
| Firmware-Update        | Gerät aktualisiert seine Firmware                              |
| Wird eingerichtet      | Controller überträgt die Konfiguration auf das Gerät           |
| Unbekannt              | Controller liefert keinen auswertbaren Zustand                 |

Neustart, Firmware-Update und Wird eingerichtet ermittelt das Modul aus dem detaillierten Zustand des Controllers, da dieser das Gerät in diesen Phasen weiterhin als verbunden meldet.

### Zuordnung vorhandener Instanzen

Eine vorhandene Instanz gehört zu einer Zeile, wenn sie an derselben Omada IO hängt und

- bei Site und Clients: dasselbe Modul und dieselbe Site-ID hat,
- bei Access Points und Switches: dasselbe Modul, dieselbe Site-ID und dieselbe MAC-Adresse hat.

Ein Agile Series Switch, der als Instanz des Moduls „Omada Switch“ angelegt wurde (oder umgekehrt), wird daher nicht zugeordnet. Die falsche Instanz erscheint als eigene Zeile mit dem Zustand `Am Controller nicht gefunden` und kann über den Konfigurator gelöscht werden; das Gerät selbst erscheint als neue Zeile.

> [!WARNING]
> Beim Löschen einer Instanz über den Konfigurator werden auch ihre Statusvariablen gelöscht, samt ggf. vorhandener Archivdaten.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Der Konfigurator legt keine Statusvariablen an.

## 6. Visualisierung

### Kachel Visualisierung

Der Konfigurator hat keine Darstellung in der Kachel Visualisierung.

### WebFront Visualisierung

Der Konfigurator hat keine Darstellung im WebFront.

## 7. PHP-Befehlsreferenz

Der Konfigurator stellt keine eigenen PHP-Befehle bereit.

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Der Konfigurator selbst hat keine Statusvariablen und keine speziellen Aktionen.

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
