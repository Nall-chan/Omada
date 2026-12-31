[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-omada-controller/145112)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOmada%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/Omada/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/Omada/actions)
[![Run Tests](https://github.com/Nall-chan/Omada/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/Omada/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# Omada Agile Series Switch <!-- omit in toc -->

Instanz für einen Switch der Omada Agile Series (ES), der von einem TP-Link Omada SDN Controller verwaltet wird.

> [!IMPORTANT]
> Dieses Modul ist nur für Switches der Agile Series (ES), die der Controller als Untertyp `es` führt. Normale Omada Switches benötigen das Modul [Omada Switch](../Omada%20Switch/). Wird ein Agile Series Switch mit dem Modul Omada Switch angelegt, lehnt der Controller die Abfrage der Konfiguration und die Schaltbefehle der Ports mit dem Fehler `-39742` ab („Für Agile Series Switches muss die passende Instanz genutzt werden.“).

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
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

- Zustand, CPU- und Speicherauslastung, Startzeit, Firmware, IP-Adresse und Anzahl der verbundenen Clients des Switches.
- PoE-Leistung des ganzen Switches und je Port.
- Verbindungszustand (Link) je Port, optional Geschwindigkeit sowie Empfangs- und Senderate je Port.
- Ports aktivieren und deaktivieren, PoE je Port ein- und ausschalten.
- Schutz vor dem Abschalten des Ports, an dem der Omada Controller hängt, sowie frei wählbarer weiterer Ports (z. B. Uplink).
- LED-Einstellung, Ortung (blinkende LED) und Neustart des Switches.
- Eigene Kachel für die Kachel-Visualisierung mit Frontansicht der Ports.

Die Instanz fragt den Controller nicht selbst zyklisch ab. Zustand, Auslastung, Ports und PoE-Werte kommen aus der regelmäßigen Abfrage der [Omada IO](../Omada%20IO/) (Geräte- und Client-Liste der Site, Intervall in der IO einstellbar). Zusätzlich liest die Instanz kurz nach der ersten Abfrage und danach alle 300 Sekunden die Konfiguration des Switches: LED-Einstellung, Portnamen, PoE-Modus und Portstatus (aktiv/deaktiviert), Geschwindigkeit, Anschlussart und LAG der Ports sowie aus der Topologie der Site den Port, an dem der Controller angeschlossen ist.

Statusvariablen werden erst angelegt, wenn der Controller den jeweiligen Wert liefert. Fehlt ein Wert, wird er nicht als 0 gewertet.

Fehlt der Switch drei Abfragen in Folge in der Geräteliste des Controllers, wechselt die Instanz in den Status `201` („Gerät am Controller nicht gefunden“). Sobald der Switch wieder gemeldet wird, ist die Instanz wieder aktiv.

> [!NOTE]
> Port aktivieren/deaktivieren, PoE ein/aus, PoE-Neustart, der Schutz des Controller-Ports und die LED-Einstellung wurden an einem Agile Series Switch (ES206GP) live geprüft. Ortung und Neustart sind am Switch nicht live geprüft (am Access Point mit demselben Aufruf geprüft).

## 2. Voraussetzungen

- Symcon ab Version 8.1
- Eine eingerichtete und aktive [Omada IO](../Omada%20IO/)
- Ein vom Omada Controller verwalteter (adoptierter) Switch der Omada Agile Series (ES)

## 3. Software-Installation

Dieses Modul ist Bestandteil der [Omada Controller Library](../README.md#3-software-installation).

## 4. Einrichten der Instanzen in Symcon

Unter `Instanz hinzufügen` ist das Modul über den Schnellfilter `Omada` zu finden (Hersteller `TP-Link`).

![Instanz hinzufügen](../imgs/create.png)

> [!TIP]
> Die Instanz sollte über den [Omada Konfigurator](../Omada%20Configurator/) angelegt werden. Er wählt anhand des Gerätetyps automatisch das passende Modul (Omada Switch oder Omada Agile Series Switch) und trägt Site-ID und MAC-Adresse ein.

Alternativ kann die Instanz unter `Instanz hinzufügen` über den Hersteller `TP-Link` oder den Schnellfilter `Omada Agile Series Switch` gefunden werden. Als übergeordnete Instanz wird die Omada IO benötigt.

- Weitere Informationen zum Hinzufügen von Instanzen in der [Dokumentation der Instanzen](https://www.symcon.de/service/dokumentation/konzepte/instanzen/#Instanz_hinzufügen)

**Konfigurationsseite:**

| Eigenschaft                                               | Name           | Typ     | Standardwert | Beschreibung                                                                                                      |
| --------------------------------------------------------- | -------------- | ------- | ------------ | ----------------------------------------------------------------------------------------------------------------- |
| Site-ID                                                   | SiteId         | string  |              | ID der Site im Omada Controller (trägt der Konfigurator ein)                                                      |
| MAC-Adresse des Geräts                                    | MAC            | string  |              | MAC-Adresse des Switches, z. B. `AA-BB-CC-DD-EE-FF` (Trennzeichen `-` oder `:`)                                   |
| Link je Port als Variablen | PortLink | boolean | false | Variable `<Portname> Verbindung` je Port |
| Geschwindigkeit je Port als Variablen | PortSpeed | boolean | false | Variable `<Portname> Geschwindigkeit` je Port |
| PoE-Leistung je Port als Variablen | PortPoe | boolean | false | Variable `<Portname> PoE-Leistung` je PoE-Port |
| Empfangs- und Senderate je Port als Variablen             | PortTraffic    | boolean | false        | Legt je Port zusätzlich Variablen für Empfangs- und Senderate an                                                  |
| Schalter „Port aktiv“ je Port als Variablen | PortSwitch | boolean | false | Schaltbare Variable `<Portname>` je Port |
| Schalter „PoE“ je Port als Variablen | PortPoeSwitch | boolean | false | Schaltbare Variable `<Portname> PoE` je PoE-Port |
| Geschützte Ports (nicht abschaltbar, z. B. Uplink: 8, 10) | ProtectedPorts | string  |              | Portnummern, die sich nicht deaktivieren lassen, getrennt durch Komma, Semikolon oder Leerzeichen (z. B. `8, 10`) |

Die Optionen von „Geschwindigkeit je Port als Variablen“ bis „Schalter „PoE“ je Port als Variablen“ stehen im aufgeklappten Panel „Zusätzliche Statusvariablen“.

Fehlen Site-ID oder MAC-Adresse, bleibt die Instanz inaktiv (Status `104`).

Im zugeklappten Panel „Namen der Port-Variablen“ (letztes Element des Formulars):

| Eigenschaft | Name | Typ | Standardwert | Beschreibung |
| ----------- | ---- | --- | ------------ | ------------ |
| Variablen automatisch umbenennen | RenameVariables | boolean | false | Vorhandene Port-Variablen folgen bei jeder Abfrage dem Portnamen im Controller und diesen Einstellungen. Selbst vergebene Variablennamen werden überschrieben |
| Präfix | NamePrefix | string | | Text vor dem Namen, Leerzeichen am Ende mit eingeben |
| Portnummer voranstellen | NameNumber | boolean | false | Nummer vor dem Portnamen |
| Typ hinten anstellen | NameType | boolean | true | Inhalt der Variable hinter dem Portnamen, z. B. `PoE` oder `Verbindung` |
| Typ „aktiv“ weglassen | NameOmitActive | boolean | true | Der Schalter „Port aktiv“ heißt nur wie der Port |
| Suffix | NameSuffix | string | | Text hinter dem Namen, Leerzeichen am Anfang mit eingeben |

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

Der Port, an dem der Omada Controller angeschlossen ist, wird automatisch aus der Topologie der Site erkannt und ist immer geschützt, auch ohne Eintrag unter „Geschützte Ports“. Geschützte Ports lassen sich nur aktivieren, nicht deaktivieren. Das Schalten von PoE ist an geschützten Ports weiterhin möglich.

Wird eine Option für Port-Variablen wieder abgewählt, löscht die Instanz deren Variablen samt Archivdaten.

Beispiel zum Setzen der Eigenschaften per Skript:

```php
IPS_SetProperty(12345, 'PortTraffic', true);
IPS_SetProperty(12345, 'ProtectedPorts', '8, 10');
IPS_ApplyChanges(12345);
```

**Aktionsbereich:**

| Schaltfläche      | Funktion                                        |
| ----------------- | ----------------------------------------------- |
| Jetzt abfragen | Liest Zustand, Konfiguration und Clients des Geräts sofort (`OMADA_Update($id)`) |
| Ortung ein        | Startet die Ortung (LED des Switches blinkt)    |
| Ortung aus        | Beendet die Ortung                              |
| Gerät neu starten | Startet den Switch neu (mit Sicherheitsabfrage) |
| Testdaten sammeln | Stellt die anonymisierten Rohdaten des Geräts als JSON-Datei zum Download bereit, z. B. für Fehlermeldungen im Forum (`OMADA_CollectTestData($id)`). |
| Firmware-Update starten | Startet nach einer Sicherheitsabfrage das Online-Update auf die neueste Firmware (`OMADA_StartFirmwareUpdate($id)`). |

> [!WARNING]
> Die Portvariablen werden nur für die gewählten Optionen angelegt (ein 24-Port-Switch erzeugt sonst bis zu 144 Variablen). Das Abwählen einer Option löscht ihre Variablen samt Archivdaten. Die Kachel zeigt alle Portwerte auch ohne Variablen; die Schalter für Port und PoE gibt es in der Kachel nur mit den Variablen.

![Konfiguration](imgs/config.png)

## 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt, sobald der Controller den jeweiligen Wert liefert. Das Löschen einzelner kann zu Fehlfunktionen führen. `<n>` steht für die Portnummer.

| Name                   | Ident              | Typ     | Beschreibung                                                                                                                                                           |
| ---------------------- | ------------------ | ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Verbindungszustand     | Status             | integer | Zustand am Controller: 0 = Getrennt, 1 = Verbunden, 2 = Ausstehend, 3 = Heartbeat ausgeblieben, 4 = Isoliert, 5 = Neustart, 6 = Firmware-Update, 7 = Wird eingerichtet |
| CPU-Auslastung         | CpuUtil            | integer | CPU-Auslastung in %                                                                                                                                                    |
| Speicherauslastung     | MemUtil            | integer | Speicherauslastung in %                                                                                                                                                |
| Läuft seit             | RunningSince       | integer | Zeitpunkt des letzten Starts (Datum/Uhrzeit)                                                                                                                           |
| Firmwareversion        | Firmware           | string  | Firmwareversion des Switches                                                                                                                                           |
| Neueste Firmware | `FirmwareLatest` | string | Neueste Firmware laut Controller (Abfrage alle 5 Minuten). |
| Firmware-Update verfügbar | `FirmwareUpdate` | boolean | `Ja`, wenn die neueste Firmware von der installierten abweicht. |
| Gesundheit | `Health` | integer | Health-Wert laut Controller (gesunde Geräte melden 10; Abfrage alle 5 Minuten). Fehlt der Wert, wird keine Variable angelegt. |
| IP-Adresse             | IPAddress          | string  | IP-Adresse des Switches                                                                                                                                                |
| Verbundene Clients     | Clients            | integer | Anzahl der Online-Clients, die der Controller an diesem Switch führt                                                                                                   |
| Ortung                 | Locate             | boolean | Ortung (blinkende LED) ein/aus, bedienbar                                                                                                                              |
| LED                    | Led                | integer | LED-Einstellung, bedienbar: 0 = Aus, 1 = An, 2 = Site-Einstellung                                                                                                      |
| PoE-Leistung           | PoePower           | float   | Aktuell abgegebene PoE-Leistung des Switches in W                                                                                                                      |
| PoE-Leistung verfügbar | PoeRemain          | float   | Noch verfügbare PoE-Leistung des Switches in W                                                                                                                         |
| \<Portname\> Verbindung      | Port\<n\>Link      | boolean | Link am Port: Getrennt/Verbunden (nur mit Eigenschaft `PortLink`)                                                                                                                                       |
| \<Portname\> Geschwindigkeit | Port\<n\>Speed | integer | Geschwindigkeit der Verbindung: 0 = Keine Verbindung, 1 = 10 Mbit/s, 2 = 100 Mbit/s, 3 = 1 Gbit/s, 4 = 2,5 Gbit/s, 5 = 10 Gbit/s, 6 = 5 Gbit/s, 7 = 25 Gbit/s, 8 = 100 Gbit/s (nur mit Eigenschaft `PortSpeed`) |
| \<Portname\> PoE-Leistung    | Port\<n\>Poe       | float   | PoE-Leistung am Port in W (nur Ports mit PoE). Ist PoE am Port ausgeschaltet, steht hier 0 W (nur mit Eigenschaft `PortPoe`)                                                                           |
| \<Portname\> PoE             | Port\<n\>PoeEnable | boolean | PoE am Port ein/aus, bedienbar (nur Ports mit PoE, nur mit Eigenschaft `PortPoeSwitch`)                                                                                                                     |
| \<Portname\>           | Port\<n\>Enable    | boolean | Port aktiviert/deaktiviert, bedienbar (nicht für Ports in einer Link-Aggregation, nur mit Eigenschaft `PortSwitch`)                                                                                      |
| \<Portname\> Empfangsrate    | Port\<n\>Rx        | float   | Empfangsrate am Port in Mbit/s (nur mit Eigenschaft `PortTraffic`)                                                                                                     |
| \<Portname\> Senderate       | Port\<n\>Tx        | float   | Senderate am Port in Mbit/s (nur mit Eigenschaft `PortTraffic`)                                                                                                        |

Hinweise:

- „Verbindungszustand“ zeigt neben dem Zustand des Controllers auch Neustart, Firmware-Update und Einrichtung an. Der Controller meldet in diesen Fällen weiterhin „Verbunden“, das Modul wertet zusätzlich den Detailzustand aus.
- Der Controller meldet für Ports mit ausgeschaltetem PoE weiterhin die zuletzt gemessenen PoE-Werte. Das Modul setzt die PoE-Leistung dieser Ports deshalb auf 0 W, solange PoE laut Konfiguration aus ist.
- „\<Portname\> PoE“ und „\<Portname\>“ werden aus der Konfiguration des Switches gelesen (alle 300 Sekunden). Änderungen in der Oberfläche des Controllers erscheinen daher erst mit der nächsten Konfigurationsabfrage, Änderungen über dieses Modul sofort.

> [!WARNING]
> Beim Schalten von PoE aktiviert das Modul am Port die Einstellung „Profil überschreiben“ (Profile Override) im Controller, sonst ignoriert der Controller die PoE-Einstellung. Diese Einstellung bleibt am Port bestehen und ist in der Oberfläche des Controllers sichtbar; sie kann dort bei Bedarf wieder zurückgenommen werden. Das Aktivieren und Deaktivieren eines Ports ändert diese Einstellung nicht.

## 6. Visualisierung

### Kachel Visualisierung

![Kachel 7 × 4](imgs/tile_instance_7x4.png)

![Kachel 3 × 2](imgs/tile_instance_3x2.png)

![Kachel 1 × 1](imgs/tile_instance_1x1.png)

![Darstellung Liste](imgs/tile_list.png)

Die Instanz bringt eine eigene Kachel mit (ab Symcon 9.1 auch maximiert als Vollbild). Der Inhalt passt sich der Größe der Kachel an:

- **Sehr klein:** Anzahl der verbundenen Ports und die PoE-Leistung.
- **Kompakt:** Kopfzeile mit Verbindungszustand, verbundenen Ports und PoE-Leistung sowie die Frontansicht des Switches. Jeder Port zeigt Verbindung, Geschwindigkeit (z. B. `100M`, `1G`, `10G`) und PoE-Leistung, ausgeschaltetes PoE und deaktivierte Ports sind gekennzeichnet.
- **Groß:** Zusätzlich die Portnamen, CPU, Speicher und Clients in der Kopfzeile, die Auswahl der LED-Einstellung (Aus/An/Site-Einstellung), die Schaltfläche zum Neustart (mit Sicherheitsabfrage) und eine Liste der verbundenen und der deaktivierten Ports mit Name, Anschlussart, Geschwindigkeit, LAG, PoE-Leistung, Empfangs- und Senderate.

Farben und Schilder der Ports (bei Switch und Gateway gleich):

| Anzeige | Bedeutung |
| ------- | --------- |
| Grün | Verbunden (ab 1 Gbit/s oder Geschwindigkeit nicht bekannt) |
| Gelb | Verbunden, aber nur mit 10 oder 100 Mbit/s oder im Halbduplex |
| Rot | Nur Gateway: WAN-Port verbunden, aber ohne Internet |
| Grau | Keine Verbindung |
| Abgeblendet mit „Aus“ | Port im Controller deaktiviert |
Die Form der Buchse zeigt die Anschlussart: RJ45 als Buchse, SFP als flacher Schacht. Ein Schild über der Buchse gibt es nur bei Besonderheiten: `LAG` mit Nummer, sonst `SFP` oder `Combo`. Ob es ein SFP- oder SFP+-Schacht ist, liefert der Controller bei Switches nicht.

Fährt man mit der Maus über einen Port, erscheinen seine Details als Liste: Portzustand, Verbindung, Geschwindigkeit, Anschlussart, LAG mit den zugehörigen Ports, PoE mit Leistung sowie Empfangs- und Senderate. Auf Touch-Geräten zeigt das Port-Fenster dieselben Angaben.

![Tooltip mit den Details eines Ports](imgs/tile_tooltip.png)

Geschwindigkeit (auch die Variablen), Anschlussart und LAG liest die Instanz zusammen mit der Konfiguration des Switches (alle 300 Sekunden und kurz nach einer Änderung der Verbindung). Die Anzeige der LAG-Nummer ist nach der Herstellerdoku umgesetzt und noch nicht an einem Switch mit LAG geprüft.

Ein Klick auf einen Port (in der Frontansicht oder in der Portliste) öffnet das Port-Fenster mit den Details des Ports. Dort gibt es getrennte Schaltflächen „Port deaktivieren“/„Port aktivieren“ und „PoE ausschalten“/„PoE einschalten“, jeweils mit Sicherheitsabfrage, sowie „PoE neu starten“. Die Schalter für Port und PoE erscheinen nur, wenn die Variablen angelegt sind (Optionen `PortSwitch`, `PortPoeSwitch`). Die Kachel führt die Aktion der Variable aus, also auch eine eigene Aktion, die dort hinterlegt ist; ist die Aktion abgeschaltet, ist der Schalter gesperrt. An geschützten Ports ist „Port deaktivieren“ gesperrt und mit einem Schloss-Hinweis versehen.

![Port-Fenster](imgs/tile_port.png)

Die Portnamen stammen aus der Konfiguration des Controllers. Ports ohne eigenen Namen erscheinen als „Port n“.

Im Port-Fenster gibt es an PoE-Ports zusätzlich `PoE neu starten` (mit Sicherheitsabfrage, nicht an geschützten Ports). Ist ein Firmware-Update verfügbar, zeigt die große Stufe die Schaltfläche `Firmware aktualisieren`.

### WebFront Visualisierung

![WebFront](imgs/webfront.png)

Im klassischen WebFront werden die Statusvariablen angezeigt, bedienbare Variablen (Ortung, LED sowie – wenn die Optionen gewählt sind – \<Portname\> PoE und \<Portname\>) können geschaltet werden. Die eigene Kachel steht dort nicht zur Verfügung. Die Symbole der Variablen sind Font-Awesome-Symbole, die das klassische WebFront nicht anzeigt.

## 7. PHP-Befehlsreferenz

Alle Funktionen geben `true` zurück, wenn der Controller den Befehl angenommen hat. Im Fehlerfall wird eine Fehlermeldung ausgegeben (bei Aufrufen aus Skripten als Warnung) und die Funktion liefert `false`. Voraussetzung ist eine eingetragene Site-ID und MAC-Adresse.

```php
bool OMADA_SetPortEnabled(integer $InstanzID, integer $Port, bool $Enable);
```

Aktiviert (`true`) oder deaktiviert (`false`) einen Port. `$Port` ist die Portnummer wie im Controller (beginnend bei 1). Der Port muss in der Geräteliste des Controllers vorhanden sein, die Instanz kennt die Ports also erst nach der ersten Abfrage der Omada IO. Geschützte Ports (Port zum Controller und Eigenschaft `ProtectedPorts`) lassen sich nicht deaktivieren, die Funktion meldet dann „Port n ist geschützt und kann nicht abgeschaltet werden.“

Beispiel:

```php
OMADA_SetPortEnabled(12345, 4, false);
```

```php
bool OMADA_SetPortPoe(integer $InstanzID, integer $Port, bool $Enable);
```

Schaltet PoE am Port `$Port` ein (`true`) oder aus (`false`). Nur für Ports mit PoE möglich, sonst meldet die Funktion „Port n unterstützt kein PoE.“ Aktiviert am Port „Profil überschreiben“ im Controller (siehe [5. Statusvariablen](#5-statusvariablen)).

Beispiel:

```php
OMADA_SetPortPoe(12345, 1, false);
```

```php
bool OMADA_SetLed(integer $InstanzID, integer $Mode);
```

Stellt die LED des Switches ein. `$Mode`: `0` = Aus, `1` = An, `2` = Einstellung der Site. Andere Werte werden mit „Ungültige LED-Einstellung.“ abgewiesen.

Beispiel:

```php
OMADA_SetLed(12345, 2);
```

```php
bool OMADA_Locate(integer $InstanzID, bool $Enable);
```

Startet (`true`) oder beendet (`false`) die Ortung, die LED des Switches blinkt dann. Am Switch nicht live geprüft (am Access Point mit demselben Aufruf geprüft).

Beispiel:

```php
OMADA_Locate(12345, true);
```

```php
bool OMADA_Reboot(integer $InstanzID);
```

Startet den Switch neu. Während des Neustarts sind die angeschlossenen Geräte nicht erreichbar, über PoE versorgte Geräte ggf. ohne Strom. Am Switch nicht live geprüft (am Access Point mit demselben Aufruf geprüft).

Beispiel:

```php
OMADA_Reboot(12345);
```

```php
bool OMADA_Update(integer $InstanzID);
```

Liest alle Daten des Geräts sofort über die Omada IO vom Controller: Zustand, Ports, Clients und die Gerätekonfiguration wie `OMADA_UpdateConfig`. Entspricht der Schaltfläche `Jetzt abfragen`. Andere Instanzen werden dabei nicht aktualisiert. Rückgabe `true` bei Erfolg.

Beispiel:

```php
OMADA_Update(12345);
```

```php
bool OMADA_UpdateConfig(integer $InstanzID);
```

Liest die Konfiguration des Switches sofort neu (LED-Einstellung, Portnamen, PoE-Modus, Portstatus, Port zum Controller), statt auf die nächste Abfrage nach 300 Sekunden zu warten. Sinnvoll, wenn Ports in der Oberfläche des Controllers geändert wurden.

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

### PoE eines Ports neu starten

```php
bool OMADA_RecoverPoe(integer $InstanzID, integer $Port);
```

Schaltet die PoE-Versorgung des Ports kurz ab und wieder ein, z. B. um eine hängende Kamera oder einen Access Point neu zu starten. `$Port` ist die Portnummer am Switch. Nur für PoE-Ports; geschützte Ports (Controller-Port und Eigenschaft `Geschützte Ports`) werden abgewiesen. Anders als `PoE aus/ein` ändert der Neustart die Port-Einstellungen am Controller nicht. Rückgabe `true`, wenn der Switch den Neustart bestätigt hat.

```php
OMADA_RecoverPoe(12345, 4);
```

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

Zusätzlich bringt die Library eigene Aktionen für Ereignisse, Ablaufpläne und den Skript-Editor mit (Kategorie der Instanz):

- `Gerät neu starten`
- `Gerät orten` (an/aus)
- `Firmware-Update starten`
- `LED einstellen`
- `Port aktivieren oder deaktivieren` (Port, an/aus)
- `PoE eines Ports schalten` (Port, an/aus)
- `PoE eines Ports neu starten` (Port)
## 9. Anhang

### 1. Changelog

Siehe [Changelog der Library](../README.md#2-changelog)

### 2. Spenden

Schenkungen als Unterstützung für den Autor werden hier akzeptiert:

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)

## 10. Lizenz

[Custom NC-SA](../LICENSE)
