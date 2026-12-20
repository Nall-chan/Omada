<?php

declare(strict_types=1);

/**
 * Konstanten, Variablendefinitionen und Umrechnung der Site-Daten (ohne Symcon-Abhängigkeit).
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */

namespace Omada\Site
{
    use Omada\Device\Definition;
    use Omada\Presentation;

    /**
     * Eigenschaften der Site-Instanz.
     */
    class Property
    {
        public const SiteId = 'SiteId';
        public const Interval = 'Interval';
    }

    /**
     * Timer der Site-Instanz.
     */
    class Timer
    {
        public const Update = 'Update';

        /** Verzögerung der Abfrage nach einem Ereignis in Millisekunden. */
        public const EventDelay = 2000;

        /** Verzögerung der Abfrage nach angefordertem Neuaufbau der Topologie in Millisekunden. */
        public const TopologyRefreshDelay = 15000;
    }

    /**
     * Pfade der Open API (relativ zu sites/{siteId}/).
     */
    class Api
    {
        public const Overview = 'dashboard/overview-diagram';
        public const Ssids = 'wireless-network/ssids';
        public const SsidEnable = 'wireless-network/ssids/%s/enable';
        public const Alerts = 'logs/alerts';
        public const Topology = 'topology';

        /** Bericht (Gesundheitsfaktor wie in der Controller-Oberfläche), POST mit start/end in Sekunden. */
        public const ReportCards = 'report/cards';

        /** Mindestabstand der Health-Abfrage in Sekunden. */
        public const HealthInterval = 300;

        /** Zeitraum des Berichts in Sekunden (wie „1D“ in der Oberfläche). */
        public const HealthPeriod = 86400;

        /** Zeitraum der Alarmzählung in Sekunden. */
        public const AlertPeriod = 86400;

        /** Zeitraum für ungelöste Alarme in Sekunden (die API verlangt einen Zeitraum). */
        public const UnresolvedPeriod = 30 * 86400;

        /** Höchstzahl der Alarme je Liste in der Kachel. */
        public const AlertListSize = 20;

        /** Mindestabstand zwischen zwei angeforderten Neuaufbauten der Topologie in Sekunden. */
        public const TopologyRefreshInterval = 300;
    }

    /**
     * Idents und Definitionen der Statusvariablen der Site.
     */
    class Variables
    {
        public const ApsConnected = 'ApsConnected';
        public const ApsDisconnected = 'ApsDisconnected';
        public const ApsIsolated = 'ApsIsolated';
        public const SwitchesConnected = 'SwitchesConnected';
        public const SwitchesDisconnected = 'SwitchesDisconnected';
        public const GatewaysConnected = 'GatewaysConnected';
        public const GatewaysDisconnected = 'GatewaysDisconnected';
        public const FreePorts = 'FreePorts';
        public const PoePower = 'PoePower';
        public const Alerts = 'Alerts';
        public const AlertsUnresolved = 'AlertsUnresolved';
        public const LastAlert = 'LastAlert';
        public const LastAlertTime = 'LastAlertTime';
        public const LastEvent = 'LastEvent';
        public const LastEventTime = 'LastEventTime';
        public const HealthSite = 'HealthSite';
        public const HealthDevices = 'HealthDevices';
        public const HealthClients = 'HealthClients';
        public const HealthWifi = 'HealthWifi';
        public const HealthWan = 'HealthWan';
        public const Ssid = 'Ssid%s';

        /** Erste Position der SSID-Schalter. */
        public const SsidPosition = 100;

        public const Definitions = [
            self::HealthSite => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Network health',
                Definition::Position     => 40,
                Definition::Presentation => self::HealthPresentation
            ],
            self::HealthDevices => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Device health',
                Definition::Position     => 41,
                Definition::Presentation => self::HealthPresentation
            ],
            self::HealthClients => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Client health',
                Definition::Position     => 42,
                Definition::Presentation => self::HealthPresentation
            ],
            self::HealthWifi => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Wi-Fi health',
                Definition::Position     => 43,
                Definition::Presentation => self::HealthPresentation
            ],
            self::HealthWan => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'WAN health',
                Definition::Position     => 44,
                Definition::Presentation => self::HealthPresentation
            ],
            self::ApsConnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Access points connected',
                Definition::Position     => 1,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'wifi']
            ],
            self::ApsDisconnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Access points disconnected',
                Definition::Position     => 2,
                Definition::Presentation => self::WarnPresentation[self::Red]
            ],
            self::ApsIsolated => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Access points isolated',
                Definition::Position     => 3,
                Definition::Presentation => self::WarnPresentation[self::Orange]
            ],
            self::SwitchesConnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Switches connected',
                Definition::Position     => 4,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::SwitchesDisconnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Switches disconnected',
                Definition::Position     => 5,
                Definition::Presentation => self::WarnPresentation[self::Red]
            ],
            self::GatewaysConnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Gateways connected',
                Definition::Position     => 6,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::GatewaysDisconnected => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Gateways disconnected',
                Definition::Position     => 7,
                Definition::Presentation => self::WarnPresentation[self::Red]
            ],
            self::FreePorts => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Free switch ports',
                Definition::Position     => 8,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::PoePower => [
                Definition::Type         => VARIABLETYPE_FLOAT,
                Definition::Name         => 'PoE power',
                Definition::Position     => 9,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'bolt', 'SUFFIX' => ' W', 'DIGITS' => 1]
            ],
            self::AlertsUnresolved => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Unresolved alerts',
                Definition::Position     => 19,
                Definition::Presentation => self::WarnPresentation[self::Red]
            ],
            self::Alerts => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Alerts (24 h)',
                Definition::Position     => 20,
                Definition::Presentation => self::WarnPresentation[self::Orange]
            ],
            self::LastAlert => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'Last alert',
                Definition::Position     => 21,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'circle-exclamation']
            ],
            self::LastAlertTime => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Last alert time',
                Definition::Position     => 22,
                Definition::Presentation => ['PRESENTATION' => Presentation::DateTime, 'DATE' => 1, 'MONTH_TEXT' => false, 'DAY_OF_THE_WEEK' => false, 'TIME' => 2]
            ],
            self::LastEvent => [
                Definition::Type         => VARIABLETYPE_STRING,
                Definition::Name         => 'Last event',
                Definition::Position     => 30,
                Definition::Presentation => ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => 'list']
            ],
            self::LastEventTime => [
                Definition::Type         => VARIABLETYPE_INTEGER,
                Definition::Name         => 'Last event time',
                Definition::Position     => 31,
                Definition::Presentation => ['PRESENTATION' => Presentation::DateTime, 'DATE' => 1, 'MONTH_TEXT' => false, 'DAY_OF_THE_WEEK' => false, 'TIME' => 2]
            ],
            self::Ssid => [
                Definition::Type         => VARIABLETYPE_BOOLEAN,
                Definition::Name         => 'WLAN %s',
                Definition::Position     => self::SsidPosition,
                Definition::Action       => true,
                Definition::Presentation => ['PRESENTATION' => Presentation::Switch, 'ICON_TRUE' => 'wifi', 'ICON_FALSE' => 'wifi', 'USE_ICON_FALSE' => false]
            ]
        ];

        /** Gesundheitsfaktor 0–100: rot unter 60, orange unter 80, sonst grün. */
        private const HealthPresentation = [
            'PRESENTATION'     => Presentation::ValuePresentation,
            'ICON'             => 'circle-check',
            'MIN'              => 0,
            'MAX'              => 100,
            'INTERVALS_ACTIVE' => true,
            'INTERVALS'        => [
                [...Presentation::Interval, 'IntervalMinValue' => 0, 'IntervalMaxValue' => 59, 'ConstantActive' => false, 'ConstantValue' => '', 'ColorActive' => true, 'ColorValue' => 0xF54F43],
                [...Presentation::Interval, 'IntervalMinValue' => 60, 'IntervalMaxValue' => 79, 'ConstantActive' => false, 'ConstantValue' => '', 'ColorActive' => true, 'ColorValue' => 0xFF9800],
                [...Presentation::Interval, 'IntervalMinValue' => 80, 'IntervalMaxValue' => 100, 'ConstantActive' => false, 'ConstantValue' => '', 'ColorActive' => true, 'ColorValue' => 0x19D400]
            ]
        ];

        private const Green = 0x19D400;
        private const Red = 0xF54F43;
        private const Orange = 0xFF9800;

        /**
         * Zähler, die ab 1 farbig hervorgehoben werden (Farbe => Darstellung).
         */
        private const WarnPresentation = [
            self::Red => [
                'PRESENTATION'     => Presentation::ValuePresentation,
                'ICON'             => 'circle-exclamation',
                'INTERVALS_ACTIVE' => true,
                'INTERVALS'        => [
                    [...Presentation::Interval, 'IntervalMinValue' => 0, 'IntervalMaxValue' => 0, 'ColorActive' => true, 'ColorValue' => self::Green],
                    [...Presentation::Interval, 'IntervalMinValue' => 1, 'IntervalMaxValue' => 100000, 'ColorActive' => true, 'ColorValue' => self::Red]
                ]
            ],
            self::Orange => [
                'PRESENTATION'     => Presentation::ValuePresentation,
                'ICON'             => 'circle-exclamation',
                'INTERVALS_ACTIVE' => true,
                'INTERVALS'        => [
                    [...Presentation::Interval, 'IntervalMinValue' => 0, 'IntervalMaxValue' => 0, 'ColorActive' => true, 'ColorValue' => self::Green],
                    [...Presentation::Interval, 'IntervalMinValue' => 1, 'IntervalMaxValue' => 100000, 'ColorActive' => true, 'ColorValue' => self::Orange]
                ]
            ]
        ];
    }

    /**
     * Umrechnung der Site-Daten in Variablenwerte [Ident => [Vorlage, Argument, Wert, Namensargument?, Position?]].
     * Nur Werte, die der Controller mitliefert.
     */
    class SiteData
    {
        /**
         * Werte aus GET dashboard/overview-diagram. Gateway-Werte nur, wenn die Site Gateways hat.
         */
        /**
         * Gesundheitsfaktoren aus POST report/cards (Karte overviewSummary). -1 bzw. fehlend = keine Bewertung, keine Variable.
         * Live 2026-12-02: Die Oberfläche zeigt siteHealthScore als „Gesundheitsfaktor“ (96).
         */
        public static function HealthValues(array $Result): array
        {
            $Summary = $Result['overviewSummary'] ?? [];
            $Map = [
                Variables::HealthSite    => 'siteHealthScore',
                Variables::HealthDevices => 'deviceHealthScore',
                Variables::HealthClients => 'clientHealthScore',
                Variables::HealthWifi    => 'wifiHealthScore',
                Variables::HealthWan     => 'wanHealthScore'
            ];
            $Values = [];
            foreach ($Map as $Ident => $Key) {
                if (is_numeric($Summary[$Key] ?? null) && ($Summary[$Key] >= 0)) {
                    $Values[$Ident] = [$Ident, null, (int) round((float) $Summary[$Key])];
                }
            }
            return $Values;
        }

        public static function OverviewValues(array $Overview): array
        {
            $Map = [
                Variables::ApsConnected         => 'connectedApNum',
                Variables::ApsDisconnected      => 'disconnectedApNum',
                Variables::ApsIsolated          => 'isolatedApNum',
                Variables::SwitchesConnected    => 'connectedSwitchNum',
                Variables::SwitchesDisconnected => 'disconnectedSwitchNum',
                Variables::FreePorts            => 'availablePorts'
            ];
            if ((int) ($Overview['totalGatewayNum'] ?? 0) > 0) {
                $Map[Variables::GatewaysConnected] = 'connectedGatewayNum';
                $Map[Variables::GatewaysDisconnected] = 'disconnectedGatewayNum';
            }
            $Values = [];
            foreach ($Map as $Ident => $Key) {
                if (is_numeric($Overview[$Key] ?? null)) {
                    $Values[$Ident] = [$Ident, null, (int) $Overview[$Key]];
                }
            }
            // Leistungsaufnahme der PoE-Ports in W (Plausibilität: Summe poePower der Ports).
            if (is_numeric($Overview['powerConsumption'] ?? null)) {
                $Values[Variables::PoePower] = [Variables::PoePower, null, round((float) $Overview['powerConsumption'], 1)];
            }
            return $Values;
        }

        /**
         * Werte aus GET logs/alerts (neueste zuerst): Anzahl und letzter Alarm.
         *
         * @param array $Result Feld result der Antwort
         * @param array $Names  MAC => Name für lesbare Texte
         */
        public static function AlertValues(array $Result, array $Names): array
        {
            $Values = [];
            if (is_numeric($Result['totalRows'] ?? null)) {
                $Values[Variables::Alerts] = [Variables::Alerts, null, (int) $Result['totalRows']];
            }
            $Alert = $Result['data'][0] ?? null;
            if (is_array($Alert) && isset($Alert['content'])) {
                $Values[Variables::LastAlert] = [Variables::LastAlert, null, self::ReadableText((string) $Alert['content'], $Names)];
                if (is_numeric($Alert['time'] ?? null)) {
                    $Values[Variables::LastAlertTime] = [Variables::LastAlertTime, null, intdiv((int) $Alert['time'], 1000)];
                }
            }
            return $Values;
        }

        /**
         * Anzahl der ungelösten Alarme aus GET logs/alerts mit filters.resolved=false.
         * Die einzelnen Einträge tragen kein Kennzeichen „gelöst“, die Trennung geht nur über den Filter.
         */
        public static function UnresolvedValues(array $Result): array
        {
            if (!is_numeric($Result['totalRows'] ?? null)) {
                return [];
            }
            return [Variables::AlertsUnresolved => [Variables::AlertsUnresolved, null, (int) $Result['totalRows']]];
        }

        /**
         * Alarmliste für die Kachel (neueste zuerst).
         *
         * @param array $Data    Feld result.data der Antwort
         * @param array $Names   MAC => Name für lesbare Texte
         * @param array $Exclude IDs, die nicht übernommen werden (ungelöste in der 24-h-Liste)
         *
         * @return array [['id', 'time' (Unix-Sekunden), 'text', 'level', 'key']]
         */
        public static function AlertList(array $Data, array $Names, array $Exclude = []): array
        {
            $List = [];
            foreach ($Data as $Alert) {
                if (!is_array($Alert) || !isset($Alert['content'])) {
                    continue;
                }
                $Id = (string) ($Alert['id'] ?? '');
                if (($Id !== '') && in_array($Id, $Exclude, true)) {
                    continue;
                }
                $List[] = [
                    'id'    => $Id,
                    'time'  => is_numeric($Alert['time'] ?? null) ? intdiv((int) $Alert['time'], 1000) : 0,
                    'text'  => self::ReadableText((string) $Alert['content'], $Names),
                    'level' => (string) ($Alert['level'] ?? ''),
                    'key'   => (string) ($Alert['key'] ?? '')
                ];
            }
            return $List;
        }

        /**
         * Schalter je SSID aus GET wireless-network/ssids (api-version v2).
         */
        public static function SsidValues(array $Ssids): array
        {
            $Values = [];
            $Position = Variables::SsidPosition;
            foreach ($Ssids as $Ssid) {
                $Id = (string) ($Ssid['ssidId'] ?? ($Ssid['id'] ?? ''));
                if (!preg_match('/^[0-9a-zA-Z]+$/', $Id) || !is_bool($Ssid['ssidEnable'] ?? null)) {
                    continue;
                }
                $Values[sprintf(Variables::Ssid, $Id)] = [Variables::Ssid, $Id, $Ssid['ssidEnable'], (string) ($Ssid['name'] ?? $Id), $Position++];
            }
            return $Values;
        }

        /**
         * Werte eines Ereignisses (Syslog) der IO.
         */
        public static function EventValues(array $Event, array $Names): array
        {
            if (!isset($Event['Text'])) {
                return [];
            }
            return [
                Variables::LastEvent     => [Variables::LastEvent, null, self::ReadableText((string) $Event['Text'], $Names)],
                Variables::LastEventTime => [Variables::LastEventTime, null, (int) ($Event['Timestamp'] ?? time())]
            ];
        }

        /**
         * Topologie für die Kachel aus GET topology (api-version v2).
         * Kanten zeigen vom Uplink-Gerät (oben) zum angeschlossenen Gerät.
         *
         * @param array $Result Feld result der Antwort
         * @param array $Status MAC => Gerätestatus aus der Geräteliste (Protocol::DeviceStatus)
         *
         * @return array ['nodes' => [...], 'edges' => [[up, down, wireless]]]
         */
        public static function Topology(array $Result, array $Status): array
        {
            $Nodes = [];
            foreach ($Result['topologyNodes'] ?? [] as $Node) {
                $Mac = strtoupper((string) ($Node['mac'] ?? ''));
                if ($Mac === '') {
                    continue;
                }
                $Wired = $Node['wiredUpLink'] ?? null;
                $Channels = array_values(array_filter([$Node['channel2g'] ?? null, $Node['channel5g'] ?? null, $Node['channel6g'] ?? null], 'is_numeric'));
                $Nodes[] = [
                    'mac'      => $Mac,
                    'name'     => (string) ($Node['name'] ?? $Mac),
                    'type'     => (string) ($Node['type'] ?? 'other'),
                    'model'    => (string) (($Node['model'] ?? '') === 'Unknown' ? '' : ($Node['model'] ?? '')),
                    'clients'  => is_numeric($Node['clientCount'] ?? null) ? (int) $Node['clientCount'] : null,
                    'status'   => array_key_exists($Mac, $Status) ? (int) $Status[$Mac] : null,
                    'port'     => is_numeric($Wired['upLinkPort']['port'] ?? null) ? (int) $Wired['upLinkPort']['port'] : null,
                    'speed'    => \Omada\Api\Protocol::LinkSpeeds[(int) ($Wired['linkSpeed'] ?? 0)] ?? null,
                    'channels' => $Channels,
                    'wireless' => isset($Node['wirelessUpLink'])
                ];
            }
            $Known = array_column($Nodes, 'wireless', 'mac');
            $Edges = [];
            foreach ($Result['topologyEdges'] ?? [] as $Edge) {
                $Up = strtoupper((string) ($Edge['upLinkMac'] ?? ''));
                $Down = strtoupper((string) ($Edge['downLinkMac'] ?? ''));
                if (array_key_exists($Up, $Known) && array_key_exists($Down, $Known)) {
                    $Edges[] = [$Up, $Down, $Known[$Down]];
                }
            }
            return ['nodes' => $Nodes, 'edges' => $Edges];
        }

        /**
         * Prüft, ob die Topologie unvollständig ist: ein Gerät mit Uplink, zu dem keine Kante führt,
         * oder mehr als ein Wurzelknoten (Knoten ohne eingehende Kante; der Baum zerfällt).
         * Live (2026-12-02): Nach kurzen Switch-Ausfällen fehlten Kanten (Fremd-Switch → APs, Wurzel-Switch → Fremd-Switch),
         * eine Kante zeigte in falscher Richtung (AP → Fremd-Switch), der Controller-Knoten fehlte.
         * Nach Aufruf der Topologie in der Controller-Oberfläche war sie wieder vollständig.
         *
         * @param array $Result Feld result von GET topology (api-version v2)
         */
        public static function HasMissingUplink(array $Result): bool
        {
            $Down = [];
            foreach ($Result['topologyEdges'] ?? [] as $Edge) {
                $Down[strtoupper((string) ($Edge['downLinkMac'] ?? ''))] = true;
            }
            $Roots = 0;
            foreach ($Result['topologyNodes'] ?? [] as $Node) {
                $Mac = strtoupper((string) ($Node['mac'] ?? ''));
                if (($Mac === '') || isset($Down[$Mac])) {
                    continue;
                }
                if (isset($Node['wiredUpLink']) || isset($Node['wirelessUpLink']) || (++$Roots > 1)) {
                    return true;
                }
            }
            return false;
        }

        /**
         * Gleicht die Topologie mit der Geräteliste ab: Status je Knoten setzen und Geräte ergänzen,
         * die in der Topologie fehlen. Der Controller lässt getrennte Geräte in GET topology weg;
         * sie erscheinen als eigener Knoten ohne Verbindung (missing = true).
         *
         * @param array $Topology Ergebnis von Topology() bzw. eines früheren Abgleichs
         * @param array $Devices  Ergebnis von DeviceInfo()
         */
        public static function MergeDevices(array $Topology, array $Devices): array
        {
            $Nodes = [];
            foreach ($Topology['nodes'] ?? [] as $Node) {
                // Früher ergänzte Geräte neu bestimmen
                if (!empty($Node['missing'])) {
                    continue;
                }
                $Node['status'] = isset($Devices[$Node['mac']]) ? $Devices[$Node['mac']]['status'] : null;
                $Nodes[] = $Node;
            }
            $Present = array_column($Nodes, 'mac');
            foreach ($Devices as $Mac => $Device) {
                if (in_array($Mac, $Present, true)) {
                    continue;
                }
                $Nodes[] = [
                    'mac'      => $Mac,
                    'name'     => $Device['name'],
                    'type'     => $Device['type'],
                    'model'    => $Device['model'],
                    'clients'  => null,
                    'status'   => $Device['status'],
                    'port'     => null,
                    'speed'    => null,
                    'channels' => [],
                    'wireless' => false,
                    'missing'  => true
                ];
            }
            return ['nodes' => $Nodes, 'edges' => $Topology['edges'] ?? []];
        }

        /**
         * Name, Typ, Modell und Status je MAC aus der Geräteliste (GET devices).
         *
         * @return array MAC => ['name', 'type', 'model', 'status' (int|null)]
         */
        public static function DeviceInfo(array $Devices): array
        {
            $Info = [];
            foreach ($Devices as $Device) {
                $Mac = strtoupper((string) ($Device['mac'] ?? ''));
                if ($Mac === '') {
                    continue;
                }
                $Info[$Mac] = [
                    'name'   => trim((string) ($Device['name'] ?? '')) ?: $Mac,
                    'type'   => (string) ($Device['type'] ?? 'other'),
                    'model'  => (string) ($Device['modelName'] ?? ($Device['model'] ?? '')),
                    'status' => \Omada\Api\Protocol::EffectiveStatus($Device['status'] ?? null, $Device['detailStatus'] ?? null)
                ];
            }
            return $Info;
        }

        /**
         * Gerätestatus je MAC aus der Geräteliste.
         */
        public static function DeviceStatus(array $Devices): array
        {
            $Status = [];
            foreach ($Devices as $Device) {
                $Value = \Omada\Api\Protocol::EffectiveStatus($Device['status'] ?? null, $Device['detailStatus'] ?? null);
                if (isset($Device['mac']) && ($Value !== null)) {
                    $Status[strtoupper((string) $Device['mac'])] = $Value;
                }
            }
            return $Status;
        }

        /**
         * Namen zu MACs aus Geräte- bzw. Client-Liste.
         */
        public static function Names(array $List): array
        {
            $Names = [];
            foreach ($List as $Entry) {
                $Mac = strtoupper((string) ($Entry['mac'] ?? ''));
                $Name = trim((string) ($Entry['name'] ?? ''));
                if (($Mac !== '') && ($Name !== '') && ($Name !== $Mac)) {
                    $Names[$Mac] = $Name;
                }
            }
            return $Names;
        }

        /**
         * Ersetzt „[ap:MAC]“, „[client:MAC]“ usw. durch den Namen, sofern bekannt.
         */
        public static function ReadableText(string $Text, array $Names): string
        {
            return (string) preg_replace_callback(
                '/\[(?:ap|switch|gateway|client|olt):([0-9A-Fa-f]{2}(?:-[0-9A-Fa-f]{2}){5})\]/',
                fn ($Match) => isset($Names[strtoupper($Match[1])]) ? $Names[strtoupper($Match[1])] : $Match[0],
                $Text
            );
        }
    }
}
