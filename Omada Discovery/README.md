[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Discovery <!-- omit in toc -->

Suche nach Omada Controllern im Netzwerk.

> [!TIP]
> Die Discovery ist der einfachste Weg, den [Omada Konfigurator](../Omada%20Configurator/) samt [Omada IO](../Omada%20IO/) anzulegen. Danach werden in der Omada IO nur noch die Zugangsdaten eingetragen.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Sucht Omada Controller (Software-, Hardware-Controller) im lokalen Netz, auf dieselbe Weise wie die Omada-App: Broadcast an UDP-Port 27001, die Antwort des Controllers ist verschlüsselt und wird mit einem bei jeder Suche neu erzeugten Schlüssel gelesen.
- Zeigt je Controller IP-Adresse, Name, Modell und Version an.
- Controller vor Version 5.12 haben keine Open API: Sie erscheinen mit dem Zusatz `(keine Open API)` hinter der Version und lassen sich nicht anlegen.
- Legt den [Omada Konfigurator](../Omada%20Configurator/) an, dazu die [Omada IO](../Omada%20IO/) mit vorausgefüllter Adresse (`https://<IP>:<HTTPS-Port>`) und Omada-ID sowie einen UDP Socket (Port 5514) für Syslog.
- Ordnet vorhandene Konfiguratoren über die Omada-ID ihrer Omada IO zu (Eigenschaft `Omada-ID` der IO), denn jede Omada-ID ist eindeutig. Weitere Konfiguratoren an einer IO mit derselben oder ohne eingetragene Omada-ID erscheinen rot ohne Zuordnung; antwortet unter der Adresse ihrer IO kein Controller, steht dort `Nicht gefunden`.
- Omada IO Instanzen ohne Konfigurator erscheinen grün (bei passender Omada-ID in der Zeile des Controllers): `Erstellen` legt dann nur den Konfigurator an und verbindet ihn mit der vorhandenen IO.

Die Suche dauert etwa 2 Sekunden. Die Gerätesuche der Konsole fragt die Discovery höchstens alle 5 Minuten ab.

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Omada Controller ab Version 5.12 (Open API) im selben Netzsegment

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

Die Discovery hat keine Eigenschaften. Die gefundenen Controller erscheinen beim Öffnen der Instanz in der Liste und können dort mit `Erstellen` angelegt werden. Anschließend in der Omada IO die Zugangsdaten eintragen und die Instanz aktivieren; im Omada Konfigurator werden danach Site, Geräte und Clients angelegt.

> [!NOTE]
> Der Controller beantwortet die Suche nur im eigenen Netzsegment (Broadcast). Läuft Symcon in einem anderen Netz, hinter NAT oder in einem Container ohne Host-Netzwerk oder blockiert eine Firewall UDP-Port 27001, findet die Discovery keinen Controller. Die Omada IO wird dann von Hand angelegt.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Keine.

## 6. Visualisierung

Keine.

## 7. PHP-Befehlsreferenz

Keine.

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**

Diese Instanz hat keine Statusvariablen.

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
