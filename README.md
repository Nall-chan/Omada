[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://github.com/Nall-chan/Omada)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Omada Controller <!-- omit in toc -->

Anbindung eines TP-Link Omada Software Defined Networking (SDN) Controllers an Symcon über die offizielle Open API des Controllers.

> [!WARNING]
> Die Library befindet sich in der Entwicklung. Funktionsumfang, Statusvariablen und Funktionen können sich bis zur ersten veröffentlichten Version noch ändern.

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
  - [Omada Clients](#omada-clients)
  - [Omada Discovery](#omada-discovery)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

- Anmeldung am Omada Controller über die Open API.
- Konfigurator zum Anlegen der Instanzen für Sites, Access Points, Switches und Clients.
- Abfrage der Zustände von Access Points, Switches und Clients.

Geplant sind unter anderem Statusvariablen und Aktionen für die Geräte (z. B. PoE, LED, Neustart, WLAN), eine Gateway-Instanz, sofortige Aktualisierung per Webhook des Controllers sowie Kacheln für Topologie und Switch-Ports.

## Vorbemerkungen

### Zur Library

Die Library nutzt ausschließlich die Open API (Northbound API) des Omada Controllers. Geräte werden nicht direkt angesprochen, sondern immer über den Controller.

### Zur Integration von Geräten

Im Omada Controller muss unter `Settings` > `Platform Integration` > `Open API` (Bezeichnung laut Herstellerdoku für Controller 6.4) ein Zugang (Credential) angelegt werden. Client ID, Client Secret und Omada ID werden in der [Omada IO](Omada%20IO/) eingetragen.

> [!IMPORTANT]
> Das Client Secret zeigt der Controller nur einmal beim Anlegen an.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Omada Software Controller oder Hardware Controller mit aktivierter Open API

## 3. Software-Installation

Über den Module Store ist die Library noch nicht verfügbar. Bis dahin kann sie im Module Control über die URL `https://github.com/Nall-chan/Omada` hinzugefügt werden.

## 4. Enthaltene Module

### [Omada IO](Omada%20IO/)

Anmeldung am Omada Controller und Weiterleitung aller Anfragen der anderen Instanzen.

### [Omada Konfigurator](Omada%20Configurator/)

Listet die Sites und Geräte des Controllers auf und legt die passenden Instanzen an.

### [Omada Site](Omada%20Site/)

Instanz für eine Site des Controllers. Ist im Aufbau.

### [Omada AP](Omada%20AP/)

Instanz für einen Omada Access Point.

### [Omada Switch](Omada%20Switch/)

Instanz für einen Omada Switch.

### [Omada Agile Series Switch](Omada%20Switch%20ES/)

Instanz für einen Switch der Omada Agile Series (ES).

### [Omada Clients](Omada%20Clients/)

Instanz für die Clients einer Site.

### [Omada Discovery](Omada%20Discovery/)

Suche nach Omada Controllern im Netzwerk. Noch nicht funktionsfähig.

## 5. Anhang

### 1. GUID der Module

| Modul                     | Typ          | GUID                                   |
| ------------------------- | ------------ | -------------------------------------- |
| Omada IO                  | I/O          | {8A16DB7A-4364-BD9F-6655-C9D50E243F30} |
| Omada Configurator        | Konfigurator | {5C9AA2D9-28F0-D21E-C9DF-E3FCF7F07A6E} |
| Omada Discovery           | Discovery    | {BA79492F-F51E-9F38-05A4-3585315E32D6} |
| Omada Site                | Gerät        | {4A7755CB-D758-0FBB-D8BE-98842C9F03F8} |
| Omada AP                  | Gerät        | {B2DEEBE5-6C9A-0670-D140-FCE85057B1C2} |
| Omada Switch              | Gerät        | {DCC8CDD7-7DB3-4901-A220-887CD79A33C4} |
| Omada Agile Series Switch | Gerät        | {2E8E4A0D-8A60-4D85-8C92-1F34A611BFEC} |
| Omada Clients             | Gerät        | {22C955CC-6574-4837-9689-875E2DC0DB8E} |

### 2. Changelog

Version 0.1:

- In Entwicklung, noch nicht veröffentlicht.

### 3. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 6. Lizenz

[Custom NC-SA](LICENSE)
