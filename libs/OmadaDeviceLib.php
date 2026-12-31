<?php

declare(strict_types=1);

/**
 * Variablendefinitionen und Umrechnung der Gerätedaten (ohne Symcon-Abhängigkeit).
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */

namespace Omada
{
    /**
     * Darstellungen (Werte der gleichnamigen Kernel-Konstanten).
     * Als eigene Konstanten abgelegt, damit die Mindestversion keine Rolle spielt.
     */
    class Presentation
    {
        public const ValuePresentation = '{3319437D-7CDE-699D-750A-3C6A3841FA75}';
        public const Switch = '{60AE6B26-B3E2-BDB1-A3A1-BE232940664B}';
        public const DateTime = '{497C4845-27FA-6E4F-AE37-5D951D3BDBF9}';
        public const Enumeration = '{52D9E126-D7D2-2CBB-5E62-4CF7BA7C5D82}';

        /**
         * Vollständiges Intervall der Wertanzeige: genau die Felder der SDK-Doku (Darstellungen/Wertanzeige),
         * keine weiteren. Jedes Intervall wird damit vollständig angegeben (`[...Presentation::Interval, …]`).
         */
        public const Interval = [
            'IntervalMinValue'   => 0,
            'IntervalMaxValue'   => 0,
            'ConstantActive'     => false,
            'ConstantValue'      => '',
            'ConversionFactor'   => 1,
            'ColorActive'        => false,
            'ColorValue'         => -1,
            'DigitsActive'       => false,
            'DigitsValue'        => 0,
            'IconActive'         => false,
            'IconValue'          => '',
            'PrefixActive'       => false,
            'PrefixValue'        => '',
            'SuffixActive'       => false,
            'SuffixValue'        => ''
        ];

        /**
         * Eintrag in OPTIONS der Wertanzeige (Felder der SDK-Doku) ohne `Value`:
         * Der Typ von `Value` richtet sich nach der Variable, jeder Eintrag gibt ihn selbst an.
         */
        public const Option = [
            'Caption'     => '',
            'IconActive'  => false,
            'IconValue'   => '',
            'ColorActive' => false,
            'ColorValue'  => -1
        ];

        /**
         * Eintrag in OPTIONS der Aufzählung (Felder der SDK-Doku) ohne `Value`:
         * Der Typ von `Value` richtet sich nach der Variable, jeder Eintrag gibt ihn selbst an.
         */
        public const EnumerationOption = [
            'Caption'    => '',
            'IconActive' => false,
            'IconValue'  => '',
            'Color'      => -1
        ];
    }
}

namespace Omada\Device
{
    use Omada\Presentation;

    /**
     * Eigenschaften der Geräte-Instanzen.
     */
    class Property
    {
        public const SiteId = 'SiteId';
        public const MAC = 'MAC';
        public const PortTraffic = 'PortTraffic';
        public const PortLink = 'PortLink';
        /** Geschwindigkeit je Port (Rohwert linkSpeed des Controllers). */
        public const PortSpeed = 'PortSpeed';
        public const PortPoe = 'PortPoe';
        public const PortSwitch = 'PortSwitch';
        public const PortPoeSwitch = 'PortPoeSwitch';

        /**
         * Optionen der Port-Variablen: Eigenschaft => Vorlagen der Variablen (Variables).
         * Abgewählt werden die Werte nur noch im Puffer der Kachel geführt.
         */
        public const PortOptions = [
            self::PortLink      => ['Port%dLink'],
            self::PortSpeed     => ['Port%dSpeed'],
            self::PortPoe       => ['Port%dPoe'],
            self::PortTraffic   => ['Port%dRx', 'Port%dTx'],
            self::PortSwitch    => ['Port%dEnable'],
            self::PortPoeSwitch => ['Port%dPoeEnable']
        ];
        public const ProtectedPorts = 'ProtectedPorts';
        /** Port-Variablen folgen dem Portnamen im Controller (überschreibt eigene Namen). */
        public const RenameVariables = 'RenameVariables';
        public const NamePrefix = 'NamePrefix';
        public const NameNumber = 'NameNumber';
        public const NameType = 'NameType';
        public const NameOmitActive = 'NameOmitActive';
        public const NameSuffix = 'NameSuffix';

        /** Aufbau der Namen der Port-Variablen (siehe PortName): Eigenschaft => Standardwert. */
        public const NameOptions = [
            self::NamePrefix     => '',
            self::NameNumber     => false,
            self::NameType       => true,
            self::NameOmitActive => true,
            self::NameSuffix     => ''
        ];

        /** Formular: Panel „Namen der Port-Variablen“ und Beispiel darin (keine Eigenschaften). */
        public const NamePanel = 'NamePanel';
        public const NamePreview = 'NamePreview';

        /** Gateway: Schalter „Internetverbindung“ je WAN-Port als Variablen. */
        public const PortInternetSwitch = 'PortInternetSwitch';
    }

    /**
     * Gerätekonfiguration (LED) aller Geräte.
     */
    class DeviceConfig
    {
        /** Timer zum Lesen der Gerätekonfiguration (LED, bei Switches auch Ports). */
        public const Timer = 'Config';

        /** Intervall in Sekunden: die Konfiguration ändert sich selten. */
        public const Interval = 300;

        /** Verzögerung nach dem ersten Polling in Millisekunden. */
        public const StartDelay = 1000;

        /** Seitengröße der Geräte- und Client-Liste. */
        public const ListPageSize = 1000;

        /** Allgemeine Konfiguration (relativ zu sites/{siteId}/, %s = MAC). */
        public const GeneralAp = 'aps/%s/general-config';
        public const GeneralSwitch = 'switches/%s/general-config';
        public const GeneralSwitchEs = 'switches/es/%s/general-config';

        /** Neueste Firmware des Geräts (curFwVer, lastFwVer, fwReleaseLog). */
        public const FirmwareInfo = 'devices/%s/latest-firmware-info';

        /** Health-Details je Gerätetyp (Query start/end in ms Pflicht). */
        public const HealthAp = 'eaps/%s/health/detail';
        public const HealthSwitch = 'switches/%s/health/detail';
        public const HealthGateway = 'gateways/%s/health/detail';

        /** Online-Update der Firmware starten (POST, ohne Body). */
        public const FirmwareUpgrade = 'devices/%s/start-online-upgrade';

        /** Zeitraum der Health-Abfrage in Sekunden. */
        public const HealthPeriod = 3600;

        /** Gateway: Zustand der WAN-Ports (relativ zu sites/{siteId}/, %s = MAC). */
        public const GatewayWanStatus = 'gateways/%s/wan-status';

        /** Gateway: Geräteinfo mit Temperatur (relativ zu sites/{siteId}/, %s = MAC). */
        public const GatewayInfo = 'gateways/%s';

        /** ISP-Last aller Gateways der Site (api-version v2, relativ zu sites/{siteId}/). */
        public const GatewayIspLoad = 'dashboard/gateway/isp/load';

        /** Gateway: Portliste mit Typ und Modus WAN/LAN (relativ zu sites/{siteId}/, %s = MAC). */
        public const GatewayPorts = 'gateways/%s/ports';

        /** Gateway: Geschwindigkeit, Duplex und Zähler je Port sowie angeschlossene Omada-Geräte (downlinkList). */
        public const GatewayPortDetails = 'gateways/%s/port-details';

        /** Gateway: Port-Konfiguration ändern (PATCH, Teilwerte status 0/1 bzw. poeMode 0/1; %s = MAC, %d = Port). */
        public const GatewayPortConfig = 'gateways/%s/ports/%d/config';

        /** Gateway: PoE eines Ports neu starten (POST ohne Body). */
        public const GatewayPoeRestart = 'gateways/%s/ports/%d/restart';

        /** Gateway: Internetverbindung eines WAN-Ports herstellen/trennen (POST {portId, operation 1 = verbinden, 0 = trennen}). */
        public const GatewayInternetState = 'gateways/%s/internet-state';

        /** Timer des Gateways für den WAN-Status nach jedem Polling. */
        public const WanTimer = 'WanStatus';

        /** Verzögerung der WAN-Abfrage nach dem Polling in ms. */
        public const WanDelay = 1000;

        /** Gültige Werte von ledSetting: 0 = aus, 1 = an, 2 = Einstellung der Site. */
        public const LedModes = [0, 1, 2];
    }

    /**
     * Port-Konfiguration der Switches (PoE-Schalter).
     */
    class SwitchConfig
    {
        /** Pfad der Port-Konfiguration eines Switches (relativ zu sites/{siteId}/). */
        public const InfoPath = 'switches/%s';

        /** Pfad der Port-Konfiguration eines Agile Series Switches. */
        public const InfoPathEs = 'switches/es/%s';

        /** Pfad zum Ändern eines Ports. */
        public const PortPath = 'switches/%s/ports/%d';

        /** Pfad zum Ein-/Ausschalten eines Ports (PUT {"status": 0|1}, ohne Profil-Override, live am ES geprüft). */
        public const PortStatusPath = 'switches/%s/ports/%d/status';

        /** PoE-Neustart (Recovery) von Ports, Body {"ports": [1, 2]}; laut Doku auch für Agile Series Switches. */
        public const PoeRecoveryPath = 'switches/%s/multi-ports/poe-recovery';

        /** Ports aller Switches der Site mit Geschwindigkeit, Duplex, Anschlussart und LAG (seitenweise, auch Agile Series). */
        public const PortOverviewPath = 'switches/ports/overview?page=%d&pageSize=%d';

        /** Ports je Seite der Port-Übersicht (Grenze der API 1000, kleiner wegen der Größe der Antwort). */
        public const PortOverviewPageSize = 500;

        /** Topologie der Site (api-version v2) zur Erkennung des Controller-Ports. */
        public const TopologyPath = 'topology';
    }

    /**
     * Status-Codes der Geräte-Instanzen.
     */
    class Status
    {
        /** Gerät fehlt mehrfach in der Geräteliste des Controllers. */
        public const NotFound = 201;

        /** Anzahl Abfragen ohne Gerät, bis der Status wechselt. */
        public const MissingLimit = 3;

        /** Abweichung der Startzeit in Sekunden, ab der sie neu geschrieben wird (Neustart). */
        public const StartTimeTolerance = 120;
    }

    /**
     * Schlüssel einer Variablendefinition.
     */
    class Definition
    {
        public const Type = 'Type';
        public const Name = 'Name';
        public const Position = 'Position';
        public const Presentation = 'Presentation';
        public const Action = 'Action';
    }

    /**
     * Idents und Definitionen der Statusvariablen.
     * Idents mit %s/%d sind Vorlagen (Funkband bzw. Port), ebenso die Namen.
     */
    class Variables
    {
        public const Status = 'Status';
        public const CpuUtil = 'CpuUtil';
        public const MemUtil = 'MemUtil';
        public const RunningSince = 'RunningSince';
        public const Firmware = 'Firmware';
        public const IPAddress = 'IPAddress';
        public const Clients = 'Clients';
        public const Locate = 'Locate';
        public const Led = 'Led';
        public const UploadRate = 'UploadRate';
        public const DownloadRate = 'DownloadRate';
        public const RadioUtil = 'Radio%sUtil';
        public const RadioClients = 'Radio%sClients';
        public const PoePower = 'PoePower';
        public const PoeRemain = 'PoeRemain';
        public const PortLink = 'Port%dLink';
        public const PortSpeed = 'Port%dSpeed';
        public const PortPoe = 'Port%dPoe';
        public const PortRx = 'Port%dRx';
        public const PortTx = 'Port%dTx';
        public const PortPoeEnable = 'Port%dPoeEnable';
        public const PortEnable = 'Port%dEnable';
        public const PortInternet = 'Port%dInternet';
        public const PublicIP = 'PublicIP';
        public const FirmwareLatest = 'FirmwareLatest';
        public const FirmwareUpdate = 'FirmwareUpdate';
        public const WanLink = 'Wan%dLink';
        public const WanInternet = 'Wan%dInternet';
        public const WanIP = 'Wan%dIP';
        public const WanDownload = 'Wan%dDownload';
        public const WanUpload = 'Wan%dUpload';
        public const WanLatency = 'Wan%dLatency';
        public const WanLoss = 'Wan%dLoss';
        public const WanProvider = 'Wan%dProvider';
        public const WanDownloadLoad = 'Wan%dDownloadLoad';
        public const WanUploadLoad = 'Wan%dUploadLoad';
        public const Temperature = 'Temperature';
        public const Health = 'Health';

        /**
         * Definitionen je Ident (Vorlage). Beschriftungen werden bei der Registrierung übersetzt.
         */
        public const Definitions = [
            self::Status => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Connection state',
                Definition::Position     => 1,
                Definition::Presentation => [
                    'PRESENTATION'     => Presentation::ValuePresentation,
                    'ICON'             => 'circle-check',
                    'INTERVALS_ACTIVE' => true,
                    'INTERVALS'        => [
                        [...Presentation::Interval, 'IntervalMinValue' => 0, 'IntervalMaxValue' => 0, 'ConstantActive' => true, 'ConstantValue' => 'Disconnected', 'ColorActive' => true, 'ColorValue' => self::Red],
                        [...Presentation::Interval, 'IntervalMinValue' => 1, 'IntervalMaxValue' => 1, 'ConstantActive' => true, 'ConstantValue' => 'Connected', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 2, 'IntervalMaxValue' => 2, 'ConstantActive' => true, 'ConstantValue' => 'Pending', 'ColorActive' => true, 'ColorValue' => self::Grey],
                        [...Presentation::Interval, 'IntervalMinValue' => 3, 'IntervalMaxValue' => 3, 'ConstantActive' => true, 'ConstantValue' => 'Heartbeat missed', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 4, 'IntervalMaxValue' => 4, 'ConstantActive' => true, 'ConstantValue' => 'Isolated', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 5, 'IntervalMaxValue' => 5, 'ConstantActive' => true, 'ConstantValue' => 'Rebooting', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 6, 'IntervalMaxValue' => 6, 'ConstantActive' => true, 'ConstantValue' => 'Upgrading', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 7, 'IntervalMaxValue' => 7, 'ConstantActive' => true, 'ConstantValue' => 'Provisioning', 'ColorActive' => true, 'ColorValue' => self::Grey]
                    ]
                ]
            ],
            self::CpuUtil => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'CPU utilization',
                Definition::Position     => 2,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'microchip', 'SUFFIX' => ' %', 'MIN' => 0, 'MAX' => 100]
            ],
            self::MemUtil => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Memory utilization',
                Definition::Position     => 3,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'microchip', 'SUFFIX' => ' %', 'MIN' => 0, 'MAX' => 100]
            ],
            self::RunningSince => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Running since',
                Definition::Position     => 4,
                Definition::Presentation => ['PRESENTATION' => Presentation::DateTime, 'DATE' => 1, 'MONTH_TEXT' => false, 'DAY_OF_THE_WEEK' => false, 'TIME' => 1]
            ],
            self::Firmware => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'Firmware version',
                Definition::Position     => 5,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'barcode']
            ],
            self::IPAddress => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'IP address',
                Definition::Position     => 6,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::Clients => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Connected clients',
                Definition::Position     => 7,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::Locate => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => 'Locate',
                Definition::Position     => 8,
                Definition::Action       => true,
                Definition::Presentation => ['PRESENTATION' => Presentation::Switch]
            ],
            self::Led => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'LED',
                Definition::Position     => 9,
                Definition::Action       => true,
                Definition::Presentation => [
                    'PRESENTATION' => Presentation::Enumeration,
                    'ICON'         => 'lightbulb',
                    'OPTIONS'      => [
                        [...Presentation::EnumerationOption, 'Value' => 0, 'Caption' => 'Off', 'IconActive' => false, 'IconValue' => '', 'Color' => -1],
                        [...Presentation::EnumerationOption, 'Value' => 1, 'Caption' => 'On', 'IconActive' => false, 'IconValue' => '', 'Color' => -1],
                        [...Presentation::EnumerationOption, 'Value' => 2, 'Caption' => 'Site setting', 'IconActive' => false, 'IconValue' => '', 'Color' => -1]
                    ]
                ]
            ],
            self::UploadRate => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'Upload rate',
                Definition::Position     => 10,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'wifi', 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::DownloadRate => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'Download rate',
                Definition::Position     => 11,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'wifi', 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::RadioUtil => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Channel utilization %s',
                Definition::Position     => 20,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'wifi', 'SUFFIX' => ' %', 'MIN' => 0, 'MAX' => 100]
            ],
            self::RadioClients => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Clients %s',
                Definition::Position     => 21,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'wifi']
            ],
            self::PoePower => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'PoE power',
                Definition::Position     => 30,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'bolt', 'SUFFIX' => ' W', 'DIGITS' => 1]
            ],
            self::PoeRemain => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'PoE power remaining',
                Definition::Position     => 31,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'bolt', 'SUFFIX' => ' W', 'DIGITS' => 1]
            ],
            self::PortLink => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => '%s link',
                Definition::Position     => 100,
                Definition::Presentation => [
                    'PRESENTATION' => Presentation::ValuePresentation,
                    'ICON'         => 'circle-check',
                    'OPTIONS'      => [
                        [...Presentation::Option, 'Value' => false, 'Caption' => 'Down', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Grey],
                        [...Presentation::Option, 'Value' => true, 'Caption' => 'Up', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Green]
                    ]
                ]
            ],
            self::PortPoe => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => '%s PoE power',
                Definition::Position     => 101,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'bolt', 'SUFFIX' => ' W', 'DIGITS' => 1]
            ],
            self::PortRx => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => '%s receive rate',
                Definition::Position     => 102,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::PortTx => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => '%s transmit rate',
                Definition::Position     => 103,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::PortPoeEnable => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => '%s PoE',
                Definition::Position     => 104,
                Definition::Action       => true,
                Definition::Presentation => ['PRESENTATION' => Presentation::Switch, 'ICON_TRUE' => 'bolt', 'ICON_FALSE' => 'bolt', 'USE_ICON_FALSE' => false]
            ],
            self::PortEnable => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => '%s active',
                Definition::Position     => 105,
                Definition::Action       => true,
                Definition::Presentation => ['PRESENTATION' => Presentation::Switch, 'ICON_TRUE' => 'network-wired', 'ICON_FALSE' => 'network-wired', 'USE_ICON_FALSE' => false]
            ],
            // Rohwert linkSpeed des Controllers (Protocol::LinkSpeeds), 0 = kein Link. Texte und Farben wie in der Kachel (libs/tile/ports.js):
            // grün ab 1 Gbit/s, orange bei 10/100 Mbit/s, grau ohne Link. Wertanzeige mit Intervallen, weil die Aufzählung nur mit Aktion geht.
            self::PortSpeed => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => '%s speed',
                Definition::Position     => 107,
                Definition::Presentation => [
                    'PRESENTATION'     => Presentation::ValuePresentation,
                    'ICON'             => 'network-wired',
                    'INTERVALS_ACTIVE' => true,
                    'INTERVALS'        => [
                        [...Presentation::Interval, 'IntervalMinValue' => 0, 'IntervalMaxValue' => 0, 'ConstantActive' => true, 'ConstantValue' => 'No link', 'ColorActive' => true, 'ColorValue' => self::Grey],
                        [...Presentation::Interval, 'IntervalMinValue' => 1, 'IntervalMaxValue' => 1, 'ConstantActive' => true, 'ConstantValue' => '10 Mbit/s', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 2, 'IntervalMaxValue' => 2, 'ConstantActive' => true, 'ConstantValue' => '100 Mbit/s', 'ColorActive' => true, 'ColorValue' => self::Orange],
                        [...Presentation::Interval, 'IntervalMinValue' => 3, 'IntervalMaxValue' => 3, 'ConstantActive' => true, 'ConstantValue' => '1 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 4, 'IntervalMaxValue' => 4, 'ConstantActive' => true, 'ConstantValue' => '2.5 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 5, 'IntervalMaxValue' => 5, 'ConstantActive' => true, 'ConstantValue' => '10 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 6, 'IntervalMaxValue' => 6, 'ConstantActive' => true, 'ConstantValue' => '5 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 7, 'IntervalMaxValue' => 7, 'ConstantActive' => true, 'ConstantValue' => '25 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green],
                        [...Presentation::Interval, 'IntervalMinValue' => 8, 'IntervalMaxValue' => 8, 'ConstantActive' => true, 'ConstantValue' => '100 Gbit/s', 'ColorActive' => true, 'ColorValue' => self::Green]
                    ]
                ]
            ],
            // Gateway: Internetverbindung eines WAN-Ports (Wert internetState aus wan-status, Schalten über internet-state)
            self::PortInternet => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => '%s internet connection',
                Definition::Position     => 106,
                Definition::Action       => true,
                Definition::Presentation => ['PRESENTATION' => Presentation::Switch, 'ICON_TRUE' => 'globe', 'ICON_FALSE' => 'globe', 'USE_ICON_FALSE' => false]
            ],
            self::FirmwareLatest => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'Latest firmware',
                Definition::Position     => 13,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'barcode']
            ],
            self::FirmwareUpdate => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => 'Firmware update available',
                Definition::Position     => 14,
                Definition::Presentation => [
                    'PRESENTATION' => Presentation::ValuePresentation,
                    'ICON'         => 'download',
                    'OPTIONS'      => [
                        [...Presentation::Option, 'Value' => false, 'Caption' => 'No', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => false, 'ColorValue' => -1],
                        [...Presentation::Option, 'Value' => true, 'Caption' => 'Yes', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Orange]
                    ]
                ]
            ],
            self::PublicIP => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'Public IP address',
                Definition::Position     => 12,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'globe']
            ],
            // Temperatur des Gateways (gateways/{mac}: temp, ganze °C laut Testdaten ER8411)
            self::Temperature => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'Temperature',
                Definition::Position     => 15,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'temperature-half', 'SUFFIX' => ' °C', 'DIGITS' => 1]
            ],
            // Health-Wert des Geräts aus …/health/detail (score). Skala laut Doku nicht beschrieben; gesunde Geräte melden 10
            // (Testdaten 2026-12-13), negative Werte bedeuten keine Daten bzw. offline und werden nicht übernommen.
            self::Health => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Health',
                Definition::Position     => 16,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'circle-check']
            ],
            // WAN-Ports des Gateways (Position 1000 + Port * 10)
            self::WanLink => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => 'WAN %d link',
                Definition::Position     => 1000,
                Definition::Presentation => [
                    'PRESENTATION' => Presentation::ValuePresentation,
                    'ICON'         => 'network-wired',
                    'OPTIONS'      => [
                        [...Presentation::Option, 'Value' => false, 'Caption' => 'Down', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Red],
                        [...Presentation::Option, 'Value' => true, 'Caption' => 'Up', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Green]
                    ]
                ]
            ],
            self::WanInternet => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => 'WAN %d internet',
                Definition::Position     => 1001,
                Definition::Presentation => [
                    'PRESENTATION' => Presentation::ValuePresentation,
                    'ICON'         => 'globe',
                    'OPTIONS'      => [
                        [...Presentation::Option, 'Value' => false, 'Caption' => 'Offline', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Red],
                        [...Presentation::Option, 'Value' => true, 'Caption' => 'Online', 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Green]
                    ]
                ]
            ],
            self::WanIP => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'WAN %d IP address',
                Definition::Position     => 1002,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::WanDownload => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'WAN %d download rate',
                Definition::Position     => 1003,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'download', 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::WanUpload => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'WAN %d upload rate',
                Definition::Position     => 1004,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'upload', 'SUFFIX' => ' Mbit/s', 'DIGITS' => 2]
            ],
            self::WanLatency => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'WAN %d latency',
                Definition::Position     => 1005,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'stopwatch', 'SUFFIX' => ' ms']
            ],
            self::WanLoss => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'WAN %d packet loss',
                Definition::Position     => 1006,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'circle-exclamation', 'SUFFIX' => ' %', 'DIGITS' => 1]
            ],
            self::WanProvider => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'WAN %d provider',
                Definition::Position     => 1007,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'globe']
            ],
            // ISP-Last: Anteil an der im Controller eingestellten Bandbreite des WAN-Ports
            self::WanDownloadLoad => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'WAN %d download load',
                Definition::Position     => 1008,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'download', 'SUFFIX' => ' %', 'DIGITS' => 1, 'MIN' => 0, 'MAX' => 100]
            ],
            self::WanUploadLoad => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'WAN %d upload load',
                Definition::Position     => 1009,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'upload', 'SUFFIX' => ' %', 'DIGITS' => 1, 'MIN' => 0, 'MAX' => 100]
            ]
        ];

        /** Farben der Wertanzeige. */
        private const Green = 0x19D400;
        private const Red = 0xF54F43;
        private const Orange = 0xFF9800;
        private const Grey = 0x808080;

        /**
         * Konkreter Ident aus Vorlage und Argument.
         */
        public static function Ident(string $Template, string|int|null $Argument): string
        {
            return ($Argument === null) ? $Template : sprintf($Template, $Argument);
        }

        /**
         * Position einer Variable; Portvariablen werden je Port nach hinten sortiert.
         */
        public static function Position(string $Template, string|int|null $Argument): int
        {
            $Position = self::Definitions[$Template][Definition::Position];
            if (is_int($Argument) && ($Position >= 100)) {
                return $Position + ($Argument * 10);
            }
            if (is_string($Argument)) {
                return $Position + (int) array_search($Argument, array_column(DeviceData::Radios, 0), true) * 2;
            }
            return $Position;
        }
    }

    /**
     * Umrechnung der Einträge aus GET sites/{siteId}/devices in Variablenwerte.
     *
     * Alle Funktionen liefern [konkreter Ident => [Vorlage, Argument, Wert]] und
     * nur Werte, die der Controller tatsächlich mitliefert (fehlend ≠ 0).
     */
    class DeviceData
    {
        /**
         * Funkmodule: Schlüssel in apInfo => [Ident-Teil, Anzeigename, radioId der Clients].
         * radioId laut Doku: 0 = 2,4 GHz, 1 = 5 GHz-1, 2 = 5 GHz-2, 3 = 6 GHz.
         */
        public const Radios = [
            'radio2g'  => ['2g', '2.4 GHz', 0],
            'radio5g'  => ['5g', '5 GHz', 1],
            'radio5g2' => ['5g2', '5 GHz-2', 2],
            'radio6g'  => ['6g', '6 GHz', 3]
        ];

        /** Umrechnung Byte/s in Mbit/s. */
        private const BytesToMbit = 8 / 1000000;

        /** Umrechnung KB/s in Mbit/s (Annahme: 1 KB = 1000 Byte). */
        private const KiloBytesToMbit = 8 * 1024 / 1000000;

        /**
         * Laufzeit aus der Textform des Controllers in Sekunden.
         * Formate: "15day(s) 54m 6s", "99day(s) 6h 56m 44s", "0 days 00:44:09".
         *
         * @return int|null null, wenn der Text nicht erkannt wird
         */
        public static function ParseUptime(string $Uptime): ?int
        {
            $Seconds = 0;
            $Found = false;
            if (preg_match('/(\d+)\s*day/i', $Uptime, $Match)) {
                $Seconds += (int) $Match[1] * 86400;
                $Found = true;
            }
            if (preg_match('/(\d+):(\d{2}):(\d{2})/', $Uptime, $Match)) {
                return $Seconds + ((int) $Match[1] * 3600) + ((int) $Match[2] * 60) + (int) $Match[3];
            }
            foreach (['h' => 3600, 'm' => 60, 's' => 1] as $Unit => $Factor) {
                if (preg_match('/(\d+)' . $Unit . '\b/', $Uptime, $Match)) {
                    $Seconds += (int) $Match[1] * $Factor;
                    $Found = true;
                }
            }
            return $Found ? $Seconds : null;
        }

        /**
         * Werte, die jedes Gerät liefert.
         */
        public static function CommonValues(array $Device): array
        {
            $Values = [];
            self::Add($Values, Variables::Status, null, \Omada\Api\Protocol::EffectiveStatus($Device['status'] ?? null, $Device['detailStatus'] ?? null), 'int');
            self::Add($Values, Variables::CpuUtil, null, $Device['cpuUtil'] ?? null, 'int');
            self::Add($Values, Variables::MemUtil, null, $Device['memUtil'] ?? null, 'int');
            self::Add($Values, Variables::Firmware, null, $Device['firmwareVersion'] ?? null, 'string');
            self::Add($Values, Variables::IPAddress, null, $Device['ip'] ?? null, 'string');
            // Startzeit = letzter Kontakt (ms) - Laufzeit; bleibt zwischen den Abfragen stabil.
            $Uptime = is_string($Device['uptime'] ?? null) ? self::ParseUptime($Device['uptime']) : null;
            if (($Uptime !== null) && is_numeric($Device['lastSeen'] ?? null)) {
                self::Add($Values, Variables::RunningSince, null, intdiv((int) $Device['lastSeen'], 1000) - $Uptime, 'int');
            }
            return $Values;
        }

        /**
         * Werte eines Access Points (apInfo). Raten laut Doku in Byte/s, hier Mbit/s.
         * Kanalauslastung = txUtil + rxUtil + interUtil (Anteile der Sendezeit in %, Summe begrenzt auf 100).
         */
        public static function AccessPointValues(array $Device): array
        {
            $Values = [];
            $Info = $Device['apInfo'] ?? null;
            if (!is_array($Info)) {
                return $Values;
            }
            if (is_numeric($Info['uploadRate'] ?? null)) {
                self::Add($Values, Variables::UploadRate, null, $Info['uploadRate'] * self::BytesToMbit, 'float');
            }
            if (is_numeric($Info['downloadRate'] ?? null)) {
                self::Add($Values, Variables::DownloadRate, null, $Info['downloadRate'] * self::BytesToMbit, 'float');
            }
            foreach (self::Radios as $Key => [$Band]) {
                $Radio = $Info[$Key] ?? null;
                if (!is_array($Radio) || !is_numeric($Radio['txUtil'] ?? null)) {
                    continue;
                }
                $Util = (int) $Radio['txUtil'] + (int) ($Radio['rxUtil'] ?? 0) + (int) ($Radio['interUtil'] ?? 0);
                self::Add($Values, Variables::RadioUtil, $Band, min(100, $Util), 'int');
            }
            return $Values;
        }

        /**
         * Funkbänder, die ein Access Point meldet (Ident-Teile).
         */
        public static function RadioBands(array $Device): array
        {
            $Bands = [];
            foreach (self::Radios as $Key => [$Band]) {
                if (is_array($Device['apInfo'][$Key] ?? null)) {
                    $Bands[] = $Band;
                }
            }
            return $Bands;
        }

        /**
         * Werte eines Switches (oswInfo).
         * PoE laut Live-Daten in W (poePower), V und mA; poeTotalPower = Budget, poeRemain = Rest.
         * Portraten ohne Einheit in der Doku; Plausibilität mit txBytes/Laufzeit ergibt Byte/s.
         *
         * @param bool $Traffic auch Empfangs- und Senderate je Port
         */
        public static function SwitchValues(array $Device, bool $Traffic): array
        {
            $Values = [];
            $Info = $Device['oswInfo'] ?? null;
            if (!is_array($Info)) {
                return $Values;
            }
            if (is_numeric($Info['poeTotalPower'] ?? null) && is_numeric($Info['poeRemain'] ?? null)) {
                self::Add($Values, Variables::PoePower, null, $Info['poeTotalPower'] - $Info['poeRemain'], 'float');
                self::Add($Values, Variables::PoeRemain, null, $Info['poeRemain'], 'float');
            }
            foreach ($Info['oswPortsSettings'] ?? [] as $Port) {
                if (!is_numeric($Port['port'] ?? null)) {
                    continue;
                }
                $Number = (int) $Port['port'];
                if (is_numeric($Port['portStatus']['linkStatus'] ?? null)) {
                    self::Add($Values, Variables::PortLink, $Number, ((int) $Port['portStatus']['linkStatus']) === 1, 'bool');
                    if (((int) $Port['portStatus']['linkStatus']) !== 1) {
                        // Ohne Link sofort 0; die Geschwindigkeit bei Link kommt aus der Port-Übersicht (PortSpeedValues).
                        self::Add($Values, Variables::PortSpeed, $Number, 0, 'int');
                    }
                }
                // Ports ohne PoE liefern die Felder nicht.
                self::Add($Values, Variables::PortPoe, $Number, $Port['poePower'] ?? null, 'float');
                if ($Traffic) {
                    if (is_numeric($Port['rxRate'] ?? null)) {
                        self::Add($Values, Variables::PortRx, $Number, $Port['rxRate'] * self::BytesToMbit, 'float');
                    }
                    if (is_numeric($Port['txRate'] ?? null)) {
                        self::Add($Values, Variables::PortTx, $Number, $Port['txRate'] * self::BytesToMbit, 'float');
                    }
                }
            }
            return $Values;
        }

        /**
         * Alle Ports eines Switches aus der Geräteliste.
         *
         * @return int[]
         */
        public static function SwitchPorts(array $Device): array
        {
            $Ports = [];
            foreach ($Device['oswInfo']['oswPortsSettings'] ?? [] as $Port) {
                if (is_numeric($Port['port'] ?? null)) {
                    $Ports[] = (int) $Port['port'];
                }
            }
            return $Ports;
        }

        /**
         * Ports mit PoE (nur sie liefern poePower in der Geräteliste).
         *
         * @return int[]
         */
        public static function PoePorts(array $Device): array
        {
            $Ports = [];
            foreach ($Device['oswInfo']['oswPortsSettings'] ?? [] as $Port) {
                if (is_numeric($Port['port'] ?? null) && array_key_exists('poePower', $Port)) {
                    $Ports[] = (int) $Port['port'];
                }
            }
            return $Ports;
        }

        /**
         * PoE-Schalter und Profile aus der Port-Konfiguration
         * (GET switches/{mac} bzw. switches/es/{mac}: portList[port, profileId, poeMode]; poeMode 1 = an, 0 = aus).
         *
         * @param int[] $PoePorts nur diese Ports bekommen einen Schalter
         *
         * @return array ['Values' => Werte wie SwitchValues, 'Profiles' => Port => profileId, 'Names' => Port => Name, 'Lag' => Ports in einem LAG]
         */
        public static function PortConfig(array $Info, array $PoePorts): array
        {
            $Values = [];
            $Profiles = [];
            $Names = [];
            $Lag = [];
            foreach ($Info['portList'] ?? [] as $Port) {
                if (!is_numeric($Port['port'] ?? null)) {
                    continue;
                }
                $Number = (int) $Port['port'];
                if (isset($Port['profileId'])) {
                    $Profiles[$Number] = (string) $Port['profileId'];
                }
                if (isset($Port['name'])) {
                    $Names[$Number] = (string) $Port['name'];
                }
                if (in_array($Number, $PoePorts, true) && is_numeric($Port['poeMode'] ?? null)) {
                    self::Add($Values, Variables::PortPoeEnable, $Number, ((int) $Port['poeMode']) === 1, 'bool');
                }
                if ($Port['lagPort'] ?? false) {
                    $Lag[] = $Number;
                }
                // status laut Doku nur gültig, wenn der Port nicht in einem LAG ist (0 = aus, 1 = an)
                if (is_numeric($Port['status'] ?? null) && !($Port['lagPort'] ?? false)) {
                    self::Add($Values, Variables::PortEnable, $Number, ((int) $Port['status']) === 1, 'bool');
                }
            }
            return ['Values' => $Values, 'Profiles' => $Profiles, 'Names' => $Names, 'Lag' => $Lag];
        }

        /**
         * Geschwindigkeit, Duplex, Anschlussart und LAG je Port eines Switches (GET switches/ports/overview, alle Switches der Site).
         * Geschwindigkeit, Duplex und Anschlussart live am ES206GP geprüft (2026-12-14). Ein Port ohne Link meldet linkSpeed 1 und duplex 1,
         * die Werte gelten daher nur bei linkStatus 1. LAG (lagSetting: id, lagId, ports, lagType) mit Testdaten von
         * TL-SG3210XHP-M2 und SG3452X geprüft (2026-12-14), dort melden Ports ohne Link linkSpeed 0 und duplex 0.
         *
         * @param array $Ports Einträge der Übersicht (data)
         * @param string $Mac  MAC des Switches (AA-BB-CC-DD-EE-FF)
         *
         * @return array Port => [code (Rohwert linkSpeed, 0 = kein Link, null = unbekannt), speed (Mbit/s oder null), duplex (1 halb, 2 voll oder null), phys (0 RJ45, 1 SFP, 3 Combo oder null),
         *               lag (Nummer oder null), lagPorts (Mitglieder), lagType (1 statisch, 2–4 LACP oder null)]
         */
        public static function SwitchPortInfo(array $Ports, string $Mac): array
        {
            $List = [];
            $Members = [];
            foreach ($Ports as $Port) {
                if (!is_array($Port) || !is_numeric($Port['port'] ?? null) || (strtoupper((string) ($Port['switchMac'] ?? '')) !== $Mac)) {
                    continue;
                }
                $Number = (int) $Port['port'];
                $Status = is_array($Port['portStatus'] ?? null) ? $Port['portStatus'] : [];
                $Link = ((int) ($Status['linkStatus'] ?? 0)) === 1;
                $Setting = is_array($Port['lagSetting'] ?? null) ? $Port['lagSetting'] : [];
                $Lag = (int) ($Setting['id'] ?? ($Setting['lagId'] ?? 0));
                $List[$Number] = [
                    'code'     => is_numeric($Status['linkStatus'] ?? null) ? self::SpeedCode($Link, $Status['linkSpeed'] ?? null) : null,
                    'speed'    => $Link ? (\Omada\Api\Protocol::LinkSpeeds[(int) ($Status['linkSpeed'] ?? 0)] ?? null) : null,
                    'duplex'   => $Link && in_array((int) ($Status['duplex'] ?? 0), [1, 2], true) ? (int) $Status['duplex'] : null,
                    'phys'     => [1 => 0, 2 => 3, 3 => 1][(int) ($Port['type'] ?? 0)] ?? null,
                    'lag'      => ($Lag > 0) ? $Lag : null,
                    'lagPorts' => [],
                    'lagType'  => (($Lag > 0) && is_numeric($Setting['lagType'] ?? null)) ? (int) $Setting['lagType'] : null
                ];
                if ($Lag > 0) {
                    $Listed = array_map('intval', array_filter(is_array($Setting['ports'] ?? null) ? $Setting['ports'] : [], 'is_numeric'));
                    $Members[$Lag] = array_merge($Members[$Lag] ?? [], [$Number], $Listed);
                }
            }
            foreach ($List as $Number => $Port) {
                if ($Port['lag'] !== null) {
                    $Unique = array_values(array_unique($Members[$Port['lag']]));
                    sort($Unique);
                    $List[$Number]['lagPorts'] = $Unique;
                }
            }
            return $List;
        }

        /**
         * Geschwindigkeit je Port als Rohwert des Controllers.
         *
         * @param array $Info Port => [code, …] (SwitchPortInfo)
         */
        public static function PortSpeedValues(array $Info): array
        {
            $Values = [];
            foreach ($Info as $Port => $Detail) {
                self::Add($Values, Variables::PortSpeed, (int) $Port, $Detail['code'] ?? null, 'int');
            }
            return $Values;
        }

        /**
         * Prüft, ob sich der Link eines bekannten Ports geändert hat (dann ist die Geschwindigkeit veraltet).
         *
         * @param array $Old Port => [link, …] vor der Aktualisierung
         * @param array $New Port => [link, …] danach
         */
        public static function LinkChanged(array $Old, array $New): bool
        {
            foreach ($New as $Port => $Values) {
                if (isset($Old[$Port]['link'], $Values['link']) && ($Old[$Port]['link'] !== $Values['link'])) {
                    return true;
                }
            }
            return false;
        }

        /**
         * Ports des Switches, an denen der Controller angeschlossen ist (GET topology, api-version v2):
         * Knoten vom Typ „omada controller“ mit Kante vom Switch und Uplink-Port.
         *
         * @return int[]
         */
        public static function ControllerPorts(array $Topology, string $Mac): array
        {
            $Mac = strtoupper($Mac);
            $Children = [];
            foreach ($Topology['topologyEdges'] ?? [] as $Edge) {
                if (strtoupper((string) ($Edge['upLinkMac'] ?? '')) === $Mac) {
                    $Children[] = strtoupper((string) ($Edge['downLinkMac'] ?? ''));
                }
            }
            $Ports = [];
            foreach ($Topology['topologyNodes'] ?? [] as $Node) {
                if ((($Node['type'] ?? '') === 'omada controller') && in_array(strtoupper((string) ($Node['mac'] ?? '')), $Children, true)
                    && is_numeric($Node['wiredUpLink']['upLinkPort']['port'] ?? null)) {
                    $Ports[] = (int) $Node['wiredUpLink']['upLinkPort']['port'];
                }
            }
            return $Ports;
        }

        /**
         * Geschützte Ports aus der Eigenschaft (z.B. „6, 8“).
         *
         * @return int[]
         */
        public static function ParsePorts(string $List): array
        {
            $Ports = [];
            foreach (preg_split('/[^0-9]+/', $List, -1, PREG_SPLIT_NO_EMPTY) as $Port) {
                $Ports[] = (int) $Port;
            }
            return array_values(array_unique($Ports));
        }

        /**
         * Body zum Schalten von PoE (PATCH switches/{mac}/ports/{port}).
         * Der ES-Switch lehnt PUT …/poe-mode und …/profile-override ab (-1001), PATCH mit
         * profileOverrideEnable funktioniert (live geprüft). Ohne Profil-Override ignoriert der Controller poe.
         */
        public static function PoeBody(string $ProfileId, bool $Enable): array
        {
            return ['profileId' => $ProfileId, 'profileOverrideEnable' => true, 'poe' => $Enable ? 1 : 0];
        }

        /**
         * LED-Einstellung aus GET …/general-config (ledSetting 0/1/2).
         */
        public static function LedValues(array $General): array
        {
            $Values = [];
            if (in_array($General['ledSetting'] ?? null, DeviceConfig::LedModes, true)) {
                self::Add($Values, Variables::Led, null, $General['ledSetting'], 'int');
            }
            return $Values;
        }

        /**
         * WLAN-Clients eines Access Points für die Kachel (Online-Liste aus GET sites/{siteId}/clients).
         * Verbindungsrate rxRate/txRate der Liste in kbit/s (Plausibilität: 150000 bei 2,4 GHz 11n = 150 Mbit/s).
         *
         * @return array Liste [name, mac, band, ssid, rssi, signal, rate (Mbit/s), uptime (s), guest]
         */
        public static function ApClients(array $Clients, string $Mac): array
        {
            $Mac = strtoupper($Mac);
            $Bands = array_column(self::Radios, 1, 2);
            $Result = [];
            foreach ($Clients as $Client) {
                if ((($Client['active'] ?? true) !== true) || !($Client['wireless'] ?? false) || (strtoupper((string) ($Client['apMac'] ?? '')) !== $Mac)) {
                    continue;
                }
                $Result[] = [
                    'name'   => (string) ($Client['name'] ?? ($Client['mac'] ?? '')),
                    'mac'    => strtoupper((string) ($Client['mac'] ?? '')),
                    'band'   => $Bands[(int) ($Client['radioId'] ?? -1)] ?? '',
                    'ssid'   => (string) ($Client['ssid'] ?? ''),
                    'rssi'   => is_numeric($Client['rssi'] ?? null) ? (int) $Client['rssi'] : null,
                    'signal' => is_numeric($Client['signalLevel'] ?? null) ? (int) $Client['signalLevel'] : null,
                    'rate'   => is_numeric($Client['rxRate'] ?? null) ? round($Client['rxRate'] / 1000, 1) : null,
                    'uptime' => is_numeric($Client['uptime'] ?? null) ? (int) $Client['uptime'] : null,
                    'guest'  => (bool) ($Client['guest'] ?? false)
                ];
            }
            usort($Result, fn ($A, $B) => strcasecmp($A['name'], $B['name']));
            return $Result;
        }

        /**
         * Anzahl der Online-Clients an einem Gerät (Liste aus GET sites/{siteId}/clients).
         *
         * @param array $Clients Einträge der Client-Liste
         * @param string $Mac    MAC des Geräts (Schreibweise wie in der API)
         * @param array $Bands   Funkbänder des Geräts (nur Access Points)
         */
        public static function ClientValues(array $Clients, string $Mac, array $Bands): array
        {
            $Mac = strtoupper($Mac);
            $Total = 0;
            $PerRadio = array_fill_keys(array_column(self::Radios, 2), 0);
            foreach ($Clients as $Client) {
                if (($Client['active'] ?? true) !== true) {
                    continue;
                }
                $Wireless = (bool) ($Client['wireless'] ?? false);
                $Device = strtoupper((string) ($Wireless ? ($Client['apMac'] ?? '') : ($Client['switchMac'] ?? '')));
                if ($Device !== $Mac) {
                    continue;
                }
                $Total++;
                if ($Wireless && array_key_exists((int) ($Client['radioId'] ?? -1), $PerRadio)) {
                    $PerRadio[(int) $Client['radioId']]++;
                }
            }
            $Values = [];
            self::Add($Values, Variables::Clients, null, $Total, 'int');
            foreach (self::Radios as [$Band, , $RadioId]) {
                if (in_array($Band, $Bands, true)) {
                    self::Add($Values, Variables::RadioClients, $Band, $PerRadio[$RadioId], 'int');
                }
            }
            return $Values;
        }

        /**
         * Neueste Firmware und ob ein Update verfügbar ist (GET devices/{mac}/latest-firmware-info).
         * Live 2026-12-02: curFwVer und lastFwVer als Text, z. B. „1.0.5 Build 20260325 Rel.31583“.
         */
        public static function FirmwareValues(array $Info): array
        {
            $Values = [];
            $Current = trim((string) ($Info['curFwVer'] ?? ''));
            $Latest = trim((string) ($Info['lastFwVer'] ?? ''));
            if ($Latest === '') {
                return $Values;
            }
            self::Add($Values, Variables::FirmwareLatest, null, $Latest, 'string');
            if ($Current !== '') {
                self::Add($Values, Variables::FirmwareUpdate, null, $Current !== $Latest, 'bool');
            }
            return $Values;
        }

        /**
         * Führt die Portwerte (Link, PoE-Leistung, Raten, aktiv, PoE ein) im Zustand für die Kachel nach.
         *
         * @param array $State  Port => [link, poe, rx, tx, enable, poeEnable]
         * @param array $Values Werte aus SwitchValues() bzw. PortConfig()['Values']
         */
        public static function UpdatePortState(array $State, array $Values): array
        {
            $Keys = [
                Variables::PortLink      => 'link',
                Variables::PortPoe       => 'poe',
                Variables::PortRx        => 'rx',
                Variables::PortTx        => 'tx',
                Variables::PortEnable    => 'enable',
                Variables::PortPoeEnable => 'poeEnable'
            ];
            foreach ($Values as [$Template, $Port, $Value]) {
                if (isset($Keys[$Template]) && is_int($Port)) {
                    $State[$Port][$Keys[$Template]] = $Value;
                }
            }
            ksort($State);
            return $State;
        }

        /**
         * Entfernt Portwerte, deren Option (Property::PortOptions) abgewählt ist.
         *
         * @param array $Enabled Eigenschaft => bool
         */
        public static function FilterPortValues(array $Values, array $Enabled): array
        {
            $Disabled = [];
            foreach (Property::PortOptions as $Option => $Templates) {
                if (!($Enabled[$Option] ?? false)) {
                    $Disabled = array_merge($Disabled, $Templates);
                }
            }
            return array_filter($Values, fn ($Value) => !in_array($Value[0], $Disabled, true));
        }

        /**
         * Fehlertext aus der Antwort des PoE-Neustarts für einen einzelnen Port, null bei Erfolg.
         * Live 2026-12-02 (ES206GP): Ports stehen mit ihrem Namen in successPorts/failPorts, z. B.
         * {"process":1,"deviceResult":{"status":0,"successPorts":["EAP Garten"],"failPorts":[],…}}.
         */
        public static function PoeRecoveryError(mixed $Result): ?string
        {
            $Device = is_array($Result) ? ($Result['deviceResult'] ?? []) : [];
            $Failed = $Device['failPorts'] ?? [];
            if (is_array($Failed) && (count($Failed) > 0)) {
                return (string) reset($Failed);
            }
            if ((int) ($Device['status'] ?? 0) !== 0) {
                return 'failed';
            }
            return null;
        }

        /**
         * Werte des Gateways aus der Geräteliste (zusätzlich zu CommonValues).
         * Gateways melden als publicIp teils die eigene LAN-Adresse (ER8411, Testdaten 2026-12-13); diese wird nicht übernommen,
         * die Adressen der WAN-Ports liefert WanValues.
         */
        public static function GatewayValues(array $Device): array
        {
            $Values = [];
            $Public = $Device['publicIp'] ?? null;
            if (is_string($Public) && ($Public === ($Device['ip'] ?? null))) {
                return $Values;
            }
            self::Add($Values, Variables::PublicIP, null, $Public, 'string');
            return $Values;
        }

        /**
         * Werte der WAN-Ports aus GET gateways/{mac}/wan-status (Testdaten eines ER8411, 2026-12-13).
         * Die Abfrage liefert nur WAN-Ports; ausgelassen werden nur reine LAN-Ports (type 2) und WAN/LAN im Modus LAN (mode 1).
         * Weitere Typen sind WAN wie SFP+ WAN (type 3) oder USB-Modem (type 4).
         * Raten in KiB/s: rxRate 7906 × 8192 = 64 765 952 bit/s entspricht genau downloadSpeed aus der ISP-Last; rxRate = Download.
         * Ein Port ohne Adresse meldet ip 0.0.0.0 (leer).
         *
         * @param array $Ports Ergebnis der Abfrage (Liste der Ports)
         */
        public static function WanValues(array $Ports): array
        {
            $Values = [];
            foreach ($Ports as $Port) {
                if (!is_array($Port) || !is_numeric($Port['port'] ?? null)) {
                    continue;
                }
                if (((int) ($Port['type'] ?? 0) === 2) || ((int) ($Port['mode'] ?? 0) === 1)) {
                    continue;
                }
                $Number = (int) $Port['port'];
                self::Add($Values, Variables::WanLink, $Number, $Port['status'] ?? null, 'bool');
                self::Add($Values, Variables::WanInternet, $Number, $Port['internetState'] ?? null, 'bool');
                $Ip = $Port['ip'] ?? ($Port['wanPortIpv4Config']['ip'] ?? null);
                if (is_string($Ip) && ($Ip !== '')) {
                    self::Add($Values, Variables::WanIP, $Number, $Ip === '0.0.0.0' ? '' : $Ip, 'string');
                }
                self::Add($Values, Variables::WanDownload, $Number, is_numeric($Port['rxRate'] ?? null) ? $Port['rxRate'] * self::KiloBytesToMbit : null, 'float');
                self::Add($Values, Variables::WanUpload, $Number, is_numeric($Port['txRate'] ?? null) ? $Port['txRate'] * self::KiloBytesToMbit : null, 'float');
                self::Add($Values, Variables::WanLatency, $Number, $Port['latency'] ?? null, 'int');
                self::Add($Values, Variables::WanLoss, $Number, $Port['loss'] ?? null, 'float');
                $Isp = trim((string) ($Port['isp'] ?? ''));
                if ($Isp !== '') {
                    self::Add($Values, Variables::WanProvider, $Number, $Isp, 'string');
                }
            }
            return $Values;
        }

        /**
         * Temperatur des Gateways aus GET gateways/{mac} (Feld temp).
         */
        public static function GatewayInfoValues(array $Info): array
        {
            $Values = [];
            self::Add($Values, Variables::Temperature, null, $Info['temp'] ?? null, 'float');
            return $Values;
        }

        /**
         * Auslastung der WAN-Ports aus GET dashboard/gateway/isp/load (v2): data[] je Gateway, ispInfo.ispArr[] je Port.
         * downloadPercent/uploadPercent sind % der eingestellten Bandbreite (Testdaten ER8411: 61,8 % bei 100 Mbit/s).
         *
         * @param string $Mac MAC des eigenen Gateways (AA-BB-CC-DD-EE-FF)
         */
        public static function IspLoadValues(array $Result, string $Mac): array
        {
            $Values = [];
            foreach ($Result['data'] ?? [] as $Gateway) {
                if (!is_array($Gateway) || (strtoupper((string) ($Gateway['mac'] ?? '')) !== $Mac)) {
                    continue;
                }
                foreach ($Gateway['ispInfo']['ispArr'] ?? [] as $Isp) {
                    if (!is_array($Isp) || !is_numeric($Isp['port'] ?? null)) {
                        continue;
                    }
                    $Number = (int) $Isp['port'];
                    self::Add($Values, Variables::WanDownloadLoad, $Number, $Isp['downloadPercent'] ?? null, 'float');
                    self::Add($Values, Variables::WanUploadLoad, $Number, $Isp['uploadPercent'] ?? null, 'float');
                }
            }
            return $Values;
        }

        /**
         * Health-Wert des Geräts aus …/health/detail (score); negative Werte (keine Daten, offline) werden nicht übernommen.
         */
        public static function HealthValues(array $Detail): array
        {
            $Values = [];
            $Score = $Detail['score'] ?? null;
            if (is_numeric($Score) && ($Score >= 0)) {
                self::Add($Values, Variables::Health, null, $Score, 'int');
            }
            return $Values;
        }

        /**
         * Ports des Gateways für Kachel und Link-Variablen (Doku Open API 6.4, Testdaten ER8411 2026-12-13).
         * - Art aus GET gateways/{mac}/ports: mode 0 WAN, mode 1 LAN; type 2 = reiner LAN-Port; type 4 bzw. mode -1 = USB-Modem (nicht dokumentiert).
         * - Link: WAN-Ports aus wan-status (status 1). LAN-Ports haben kein Link-Feld: Ein Port mit Omada-Gerät (downlinkList) ist verbunden;
         *   ohne Gerät gilt speed 1 (10 Mbit/s) + duplex 1 (halb) + rx/tx 0 als „kein Link“ (Annahme: so melden sich alle freien Ports).
         * - Geschwindigkeit aus port-details (1 = 10 Mbit/s … 5 = 10 Gbit/s), nur bei Link.
         * - Ohne port-details (ER8411 FW 1.4.5 meldet -1600, Testdaten guwen 2026-12-20): Link und Geschwindigkeit der WAN-Ports
         *   aus wan-status (speed/duplex wie port-details), LAN-Ports ohne Gerät mit Link null (unbekannt).
         * - Port aktiviert und PoE aus portConfigs von GET gateways/{mac} (Konfiguration, nicht im Schema der Doku); PoE zusätzlich aus wan-status (poe 1).
         * - WAN-Ports zusätzlich Internet, IP, Beschreibung, Raten (KiB/s → Mbit/s) und Auslastung (ISP-Last).
         *
         * @param array $Ports    Ergebnis von gateways/{mac}/ports (Liste)
         * @param array|null $Details Ergebnis von gateways/{mac}/port-details (portDetails, downlinkList), null wenn nicht verfügbar
         * @param array $Info     Ergebnis von gateways/{mac} (portConfigs)
         * @param array $Wan      Ergebnis von gateways/{mac}/wan-status (Liste)
         * @param array $IspLoad  Ergebnis von dashboard/gateway/isp/load
         * @param string $Mac     MAC des Gateways (AA-BB-CC-DD-EE-FF) für die ISP-Last
         *
         * @return array Liste je Port: port, name, kind (wan|lan|usb), phys, link (null = unbekannt), code (Rohwert speed, 0 = kein Link), speed (Mbit/s), duplex, enable, poe, device,
         *               bei WAN zusätzlich internet, ip, desc, rx, tx, loadDown, loadUp
         */
        public static function GatewayPortList(array $Ports, ?array $Details, array $Info, array $Wan, array $IspLoad, string $Mac): array
        {
            $Available = $Details !== null;
            $Details ??= [];
            $Detail = self::ByPort($Details['portDetails'] ?? []);
            $Config = self::ByPort($Info['portConfigs'] ?? []);
            $WanPorts = self::ByPort($Wan);
            $Devices = [];
            foreach ($Details['downlinkList'] ?? [] as $Downlink) {
                if (is_array($Downlink) && is_numeric($Downlink['port'] ?? null) && (trim((string) ($Downlink['deviceName'] ?? '')) !== '')) {
                    $Devices[(int) $Downlink['port']] = trim((string) $Downlink['deviceName']);
                }
            }
            $Load = [];
            foreach ($IspLoad['data'] ?? [] as $Gateway) {
                if (is_array($Gateway) && (strtoupper((string) ($Gateway['mac'] ?? '')) === $Mac)) {
                    $Load = self::ByPort($Gateway['ispInfo']['ispArr'] ?? []);
                }
            }
            $List = [];
            foreach ($Ports as $Port) {
                if (!is_array($Port) || !is_numeric($Port['port'] ?? null)) {
                    continue;
                }
                $Number = (int) $Port['port'];
                $Type = (int) ($Port['type'] ?? 0);
                $Mode = (int) ($Port['mode'] ?? 0);
                $Kind = (($Type === 4) || ($Mode === -1)) ? 'usb' : ((($Type === 2) || ($Mode === 1)) ? 'lan' : 'wan');
                $W = $WanPorts[$Number] ?? null;
                // Ohne port-details liefert wan-status Geschwindigkeit und Duplex der WAN-Ports (gleiche Kodierung).
                $D = $Detail[$Number] ?? ((!$Available && ($W !== null)) ? $W : []);
                if ($Kind === 'usb') {
                    $Link = false;
                } elseif ($W !== null) {
                    $Link = ((int) ($W['status'] ?? 0)) === 1;
                } elseif (isset($Devices[$Number])) {
                    $Link = true;
                } elseif (!$Available) {
                    $Link = null;
                } else {
                    $Link = !(((int) ($D['speed'] ?? 1) === 1) && ((int) ($D['duplex'] ?? 1) === 1) && ((int) ($D['rx'] ?? 0) === 0) && ((int) ($D['tx'] ?? 0) === 0));
                }
                $Entry = [
                    'port'    => $Number,
                    'name'    => (string) ($Port['name'] ?? ''),
                    'kind'    => $Kind,
                    'phys'    => (int) ($Port['physicalType'] ?? 0),
                    'link'    => $Link,
                    'code'    => self::SpeedCode($Link, $D['speed'] ?? null),
                    'speed'   => $Link ? (\Omada\Api\Protocol::LinkSpeeds[(int) ($D['speed'] ?? 0)] ?? null) : null,
                    'duplex'  => is_numeric($D['duplex'] ?? null) ? (int) $D['duplex'] : null,
                    'enable'  => ($Kind !== 'usb') && is_numeric($Config[$Number]['status'] ?? null) ? ((int) $Config[$Number]['status'] === 1) : null,
                    'poe'     => (((int) ($W['poe'] ?? 0)) === 1) || (((int) ($Config[$Number]['poeMode'] ?? 0)) === 1),
                    // PoE schaltbar nur mit poeMode in der Konfiguration (ER8411 ohne PoE meldet keins, wan-status aber poe false)
                    'poePort' => is_numeric($Config[$Number]['poeMode'] ?? null),
                    'device'  => $Devices[$Number] ?? null
                ];
                if (($Kind === 'wan') && ($W !== null)) {
                    $Ip = $W['ip'] ?? ($W['wanPortIpv4Config']['ip'] ?? '');
                    $Entry += [
                        'internet' => ((int) ($W['internetState'] ?? 0)) === 1,
                        'ip'       => (is_string($Ip) && ($Ip !== '0.0.0.0')) ? $Ip : '',
                        'desc'     => trim((string) ($W['portDesc'] ?? '')),
                        'rx'       => is_numeric($W['rxRate'] ?? null) ? round($W['rxRate'] * self::KiloBytesToMbit, 2) : null,
                        'tx'       => is_numeric($W['txRate'] ?? null) ? round($W['txRate'] * self::KiloBytesToMbit, 2) : null,
                        'loadDown' => is_numeric($Load[$Number]['downloadPercent'] ?? null) ? (float) $Load[$Number]['downloadPercent'] : null,
                        'loadUp'   => is_numeric($Load[$Number]['uploadPercent'] ?? null) ? (float) $Load[$Number]['uploadPercent'] : null
                    ];
                }
                $List[] = $Entry;
            }
            return $List;
        }

        /**
         * Port-Variablen des Gateways für die gewählten Optionen:
         * Link nur für LAN-Ports (WAN-Ports haben „WAN x Verbindung“), Geschwindigkeit für WAN- und LAN-Ports, „Port aktiv“ für Ports mit status in der Konfiguration,
         * „PoE“ für Ports mit poeMode, „Internetverbindung“ für WAN-Ports aus wan-status.
         *
         * @param array $List    Ergebnis von GatewayPortList
         * @param array $Enabled Eigenschaft => bool (Property::PortLink, PortSpeed, PortSwitch, PortPoeSwitch, PortInternetSwitch)
         */
        public static function GatewayPortValues(array $List, array $Enabled): array
        {
            $Values = [];
            foreach ($List as $Port) {
                $Number = (int) $Port['port'];
                $Kind = $Port['kind'] ?? '';
                if (($Enabled[Property::PortLink] ?? false) && ($Kind === 'lan') && is_bool($Port['link'])) {
                    self::Add($Values, Variables::PortLink, $Number, (bool) $Port['link'], 'bool');
                }
                if (($Enabled[Property::PortSpeed] ?? false) && ($Kind !== 'usb')) {
                    self::Add($Values, Variables::PortSpeed, $Number, $Port['code'] ?? null, 'int');
                }
                if (($Enabled[Property::PortSwitch] ?? false) && is_bool($Port['enable'] ?? null)) {
                    self::Add($Values, Variables::PortEnable, $Number, $Port['enable'], 'bool');
                }
                if (($Enabled[Property::PortPoeSwitch] ?? false) && ($Port['poePort'] ?? false)) {
                    self::Add($Values, Variables::PortPoeEnable, $Number, (bool) $Port['poe'], 'bool');
                }
                if (($Enabled[Property::PortInternetSwitch] ?? false) && ($Kind === 'wan') && is_bool($Port['internet'] ?? null)) {
                    self::Add($Values, Variables::PortInternet, $Number, $Port['internet'], 'bool');
                }
            }
            return $Values;
        }

        /**
         * Anzeigename eines Funkbands (für Variablennamen).
         */
        public static function BandName(string $Band): string
        {
            foreach (self::Radios as [$Key, $Name]) {
                if ($Key === $Band) {
                    return $Name;
                }
            }
            return $Band;
        }

        /**
         * Rohwert der Geschwindigkeit (linkSpeed). Ports ohne Link melden je nach Modell 0 oder 1 (= 10 Mbit/s), daher dort immer 0.
         *
         * @return int|null null = Link oder Geschwindigkeit nicht bekannt
         */
        private static function SpeedCode(?bool $Link, mixed $Raw): ?int
        {
            if ($Link === false) {
                return 0;
            }
            return ($Link && is_numeric($Raw) && ((int) $Raw > 0)) ? (int) $Raw : null;
        }

        /**
         * Einträge einer Liste nach dem Feld port (Einträge ohne Portnummer entfallen).
         */
        private static function ByPort(mixed $List): array
        {
            $Result = [];
            foreach (is_array($List) ? $List : [] as $Entry) {
                if (is_array($Entry) && is_numeric($Entry['port'] ?? null)) {
                    $Result[(int) $Entry['port']] = $Entry;
                }
            }
            return $Result;
        }

        /**
         * Fügt einen Wert hinzu, wenn er vorhanden ist, und wandelt ihn in den Variablentyp.
         */
        private static function Add(array &$Values, string $Template, string|int|null $Argument, mixed $Value, string $Type): void
        {
            if (($Value === null) || (($Type !== 'string') && ($Type !== 'bool') && !is_numeric($Value))) {
                return;
            }
            switch ($Type) {
                case 'int':
                    $Value = (int) $Value;
                    break;
                case 'float':
                    $Value = round((float) $Value, 3);
                    break;
                case 'bool':
                    $Value = (bool) $Value;
                    break;
                default:
                    $Value = (string) $Value;
            }
            // Funkbänder im Namen mit Anzeigenamen (2.4 GHz), Ports mit Nummer.
            $NameArgument = is_string($Argument) ? self::BandName($Argument) : $Argument;
            $Values[Variables::Ident($Template, $Argument)] = [$Template, $Argument, $Value, $NameArgument, Variables::Position($Template, $Argument)];
        }
    }
}
