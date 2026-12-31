<?php

declare(strict_types=1);

use Omada\Clients\ClientList;
use Omada\Clients\Presence;
use Omada\Clients\Variables as ClientVariables;
use Omada\Device\Definition;
use Omada\Device\DeviceData;
use Omada\Device\Property;
use Omada\Device\Variables;
use Omada\PortName;
use PHPUnit\Framework\TestCase;

include_once __DIR__ . '/stubs/autoload.php';
require_once __DIR__ . '/../libs/OmadaLib.php';
require_once __DIR__ . '/PresentationSchema.php';

/**
 * Tests der Variablendefinitionen und der Umrechnung der Gerätedaten.
 * Beispieldaten sind gekürzte Live-Daten (Controller 6.4.0.33) ohne Seriennummern.
 */
class OmadaDeviceLibTest extends TestCase
{
    private const Switch = [
        'mac'             => 'A8-29-48-00-00-01',
        'type'            => 'switch',
        'subtype'         => 'es',
        'ip'              => '192.168.1.4',
        'uptime'          => '15day(s) 54m 6s',
        'status'          => 1,
        'lastSeen'        => 1796147967935,
        'cpuUtil'         => 5,
        'memUtil'         => 62,
        'firmwareVersion' => '1.0.5 Build 20260325 Rel.31583',
        'oswInfo'         => [
            'poeTotalPower'    => 65,
            'poeRemain'        => 50.5,
            'oswPortsSettings' => [
                ['port' => 1, 'portStatus' => ['linkStatus' => 1], 'txRate' => 32249, 'rxRate' => 435083, 'poePower' => 5.7, 'poeVoltage' => 52.4, 'poeCurrent' => 110],
                ['port' => 5, 'portStatus' => ['linkStatus' => 0], 'txRate' => 0, 'rxRate' => 0]
            ]
        ]
    ];

    private const AccessPoint = [
        'mac'      => '20-23-51-00-00-02',
        'type'     => 'ap',
        'uptime'   => '99day(s) 6h 56m 44s',
        'status'   => 1,
        'lastSeen' => 1796147966908,
        'cpuUtil'  => 5,
        'apInfo'   => [
            'uploadRate'   => 13592,
            'downloadRate' => 2267040,
            'radio2g'      => ['txUtil' => 8, 'rxUtil' => 24, 'interUtil' => 1],
            'radio5g'      => ['txUtil' => 60, 'rxUtil' => 40, 'interUtil' => 10]
        ]
    ];

    public function testParseUptime(): void
    {
        $this->assertSame(15 * 86400 + 54 * 60 + 6, DeviceData::ParseUptime('15day(s) 54m 6s'));
        $this->assertSame(99 * 86400 + 6 * 3600 + 56 * 60 + 44, DeviceData::ParseUptime('99day(s) 6h 56m 44s'));
        $this->assertSame(44 * 60 + 9, DeviceData::ParseUptime('0 days 00:44:09'));
        $this->assertSame(17, DeviceData::ParseUptime('17s'));
        $this->assertNull(DeviceData::ParseUptime(''));
    }

    public function testCommonValues(): void
    {
        $Values = DeviceData::CommonValues(self::Switch);
        $this->assertSame(1, $Values[Variables::Status][2]);
        $this->assertSame(62, $Values[Variables::MemUtil][2]);
        $this->assertSame('192.168.1.4', $Values[Variables::IPAddress][2]);
        $this->assertSame(1796147967 - (15 * 86400 + 54 * 60 + 6), $Values[Variables::RunningSince][2]);
    }

    public function testMissingValuesAreNotZero(): void
    {
        // Ein getrenntes Gerät liefert keine Auslastung: Variablen behalten ihren Wert.
        $Values = DeviceData::CommonValues(['mac' => 'AA-BB-CC-DD-EE-FF', 'status' => 0]);
        $this->assertSame([Variables::Status], array_keys($Values));
        $this->assertSame([], DeviceData::AccessPointValues(['apInfo' => null]));
        $this->assertSame([], DeviceData::SwitchValues([], true));
    }

    public function testAccessPointValues(): void
    {
        $Values = DeviceData::AccessPointValues(self::AccessPoint);
        // Byte/s → Mbit/s
        $this->assertEqualsWithDelta(18.13632, $Values[Variables::DownloadRate][2], 0.001);
        $this->assertSame(33, $Values['Radio2gUtil'][2]);
        // Summe begrenzt auf 100 %
        $this->assertSame(100, $Values['Radio5gUtil'][2]);
        $this->assertSame(['2g', '5g'], DeviceData::RadioBands(self::AccessPoint));
    }

    public function testSwitchValues(): void
    {
        $Values = DeviceData::SwitchValues(self::Switch, false);
        $this->assertEqualsWithDelta(14.5, $Values[Variables::PoePower][2], 0.001);
        $this->assertTrue($Values['Port1Link'][2]);
        $this->assertFalse($Values['Port5Link'][2]);
        $this->assertEqualsWithDelta(5.7, $Values['Port1Poe'][2], 0.001);
        // Ohne Link steht die Geschwindigkeit sofort auf 0, mit Link kommt sie aus der Port-Übersicht
        $this->assertSame(0, $Values['Port5Speed'][2]);
        $this->assertArrayNotHasKey('Port1Speed', $Values);
        // Port ohne PoE-Felder bekommt keine PoE-Variable, ohne Option keine Raten.
        $this->assertArrayNotHasKey('Port5Poe', $Values);
        $this->assertArrayNotHasKey('Port1Rx', $Values);
        $Values = DeviceData::SwitchValues(self::Switch, true);
        // Byte/s → Mbit/s, auf 3 Stellen gerundet
        $this->assertSame(3.481, $Values['Port1Rx'][2]);
        $this->assertSame([Variables::PortRx, 1], array_slice($Values['Port1Rx'], 0, 2));
    }

    public function testGatewayValues(): void
    {
        // Aufbau laut Doku (getWanStatus) und Testdaten ER8411: WAN, WAN/LAN im LAN-Modus, LAN, WAN/LAN als WAN, SFP+ WAN (type 3) ohne Adresse
        $Ports = [
            ['port' => 1, 'type' => 0, 'mode' => 0, 'status' => 1, 'internetState' => 1, 'ip' => '203.0.113.7', 'rxRate' => 12500, 'txRate' => 1250, 'latency' => 12, 'loss' => 0.5, 'isp' => 'Provider'],
            ['port' => 2, 'type' => 1, 'mode' => 1, 'status' => 1],
            ['port' => 3, 'type' => 2, 'status' => 1],
            ['port' => 4, 'type' => 1, 'mode' => 0, 'status' => 0, 'internetState' => 0, 'wanPortIpv4Config' => ['ip' => '198.51.100.2']],
            ['port' => 5, 'type' => 3, 'mode' => 0, 'status' => 0, 'internetState' => 0, 'ip' => '0.0.0.0', 'rxRate' => 0, 'txRate' => 0],
            ['port' => 6, 'type' => 1, 'mode' => 0, 'status' => 1, 'internetState' => 1, 'ip' => '203.0.113.4', 'rxRate' => 7906, 'txRate' => 30]
        ];
        $Values = DeviceData::WanValues($Ports);
        $this->assertTrue($Values['Wan1Link'][2]);
        $this->assertTrue($Values['Wan1Internet'][2]);
        $this->assertSame('203.0.113.7', $Values['Wan1IP'][2]);
        // KiB/s → Mbit/s (12500 KiB/s = 102,4 Mbit/s)
        $this->assertEqualsWithDelta(102.4, $Values['Wan1Download'][2], 0.001);
        $this->assertEqualsWithDelta(10.24, $Values['Wan1Upload'][2], 0.001);
        // Testdaten ER8411: rxRate 7906 entspricht downloadSpeed 64 765 952 bit/s der ISP-Last, txRate 30 = 245 760 bit/s
        $this->assertEqualsWithDelta(64.765952, $Values['Wan6Download'][2], 0.001);
        $this->assertEqualsWithDelta(0.24576, $Values['Wan6Upload'][2], 0.001);
        // SFP+ WAN (type 3) wird berücksichtigt, ohne Adresse leer statt 0.0.0.0
        $this->assertFalse($Values['Wan5Link'][2]);
        $this->assertSame('', $Values['Wan5IP'][2]);
        $this->assertSame(12, $Values['Wan1Latency'][2]);
        $this->assertSame('Provider', $Values['Wan1Provider'][2]);
        $this->assertSame([Variables::WanLink, 1], array_slice($Values['Wan1Link'], 0, 2));
        // LAN-Ports und WAN/LAN im LAN-Modus nicht, fehlende Werte nicht als 0
        $this->assertArrayNotHasKey('Wan2Link', $Values);
        $this->assertArrayNotHasKey('Wan3Link', $Values);
        $this->assertFalse($Values['Wan4Internet'][2]);
        $this->assertSame('198.51.100.2', $Values['Wan4IP'][2]);
        $this->assertArrayNotHasKey('Wan4Download', $Values);
        $this->assertSame('203.0.113.9', DeviceData::GatewayValues(['publicIp' => '203.0.113.9'])[Variables::PublicIP][2]);
        $this->assertSame([], DeviceData::GatewayValues([]));
        // Testdaten ER8411: Temperatur, ISP-Last nur des eigenen Gateways
        $this->assertSame(54.0, DeviceData::GatewayInfoValues(['temp' => 54])['Temperature'][2]);
        $this->assertSame([], DeviceData::GatewayInfoValues([]));
        $Load = ['data' => [
            ['mac' => 'AA-BB-CC-00-00-01', 'ispInfo' => ['ispArr' => [
                ['port' => 1, 'downloadSpeed' => '0.0'],
                ['port' => 4, 'downloadPercent' => 61.8, 'uploadPercent' => 0.6]
            ]]],
            ['mac' => 'AA-BB-CC-00-00-02', 'ispInfo' => ['ispArr' => [['port' => 2, 'downloadPercent' => 5]]]]
        ]];
        $Values = DeviceData::IspLoadValues($Load, 'AA-BB-CC-00-00-01');
        $this->assertSame(61.8, $Values['Wan4DownloadLoad'][2]);
        $this->assertSame(0.6, $Values['Wan4UploadLoad'][2]);
        $this->assertArrayNotHasKey('Wan1DownloadLoad', $Values);
        $this->assertArrayNotHasKey('Wan2DownloadLoad', $Values);
        // Health: gültiger Wert, keine Daten (-1) und offline (-3) nicht übernehmen
        $this->assertSame(10, DeviceData::HealthValues(['score' => 10])['Health'][2]);
        $this->assertSame(0, DeviceData::HealthValues(['score' => 0])['Health'][2]);
        $this->assertSame([], DeviceData::HealthValues(['score' => -1]));
        $this->assertSame([], DeviceData::HealthValues(['score' => -3]));
        // ER8411 meldet als publicIp die eigene LAN-Adresse: nicht übernehmen
        $this->assertSame([], DeviceData::GatewayValues(['publicIp' => '192.168.0.1', 'ip' => '192.168.0.1']));
    }

    public function testGatewayPortList(): void
    {
        // Aufbau wie Testdaten ER8411 (gekürzt, Werte erfunden): fester SFP+ WAN ohne Link, SFP+ LAN zum Switch,
        // freier SFP-Port, WAN/LAN als WAN, belegter Kupferport ohne Omada-Gerät, gesperrter Port mit PoE, USB-Modem
        $Ports = [
            ['port' => 1, 'name' => 'SFP+ WAN1', 'type' => 3, 'physicalType' => 2, 'mode' => 0],
            ['port' => 2, 'name' => 'SFP+ WAN/LAN2', 'type' => 1, 'physicalType' => 2, 'mode' => 1],
            ['port' => 3, 'name' => 'SFP WAN/LAN3', 'type' => 1, 'physicalType' => 1, 'mode' => 1],
            ['port' => 4, 'name' => 'WAN/LAN4', 'type' => 1, 'physicalType' => 0, 'mode' => 0],
            ['port' => 5, 'name' => 'WAN/LAN5', 'type' => 1, 'physicalType' => 0, 'mode' => 1],
            ['port' => 6, 'name' => 'LAN6', 'type' => 2, 'physicalType' => 0],
            ['port' => 12, 'name' => 'USB Modem', 'type' => 4, 'mode' => -1]
        ];
        $Details = [
            'portDetails' => [
                ['port' => 1, 'speed' => 1, 'duplex' => 1, 'rx' => 0, 'tx' => 0],
                ['port' => 2, 'speed' => 5, 'duplex' => 2, 'rx' => 1000, 'tx' => 2000],
                ['port' => 3, 'speed' => 1, 'duplex' => 1, 'rx' => 0, 'tx' => 0],
                ['port' => 4, 'speed' => 2, 'duplex' => 2, 'rx' => 500, 'tx' => 50],
                ['port' => 5, 'speed' => 3, 'duplex' => 2, 'rx' => 10, 'tx' => 20],
                ['port' => 6, 'speed' => 1, 'duplex' => 1, 'rx' => 0, 'tx' => 0],
                ['port' => 12, 'rx' => 0, 'tx' => 0]
            ],
            'downlinkList' => [['port' => 2, 'name' => 'SFP+ WAN/LAN2', 'deviceName' => 'Switch A']]
        ];
        $Info = ['portConfigs' => [
            ['port' => 1, 'linkSpeed' => 10000, 'status' => 1],
            ['port' => 2, 'linkSpeed' => 10000, 'status' => 1],
            ['port' => 6, 'linkSpeed' => 0, 'status' => 0, 'poeMode' => 1]
        ]];
        $Wan = [
            ['port' => 1, 'type' => 3, 'mode' => 0, 'status' => 0, 'internetState' => 0, 'ip' => '0.0.0.0', 'rxRate' => 0, 'txRate' => 0],
            ['port' => 4, 'type' => 1, 'mode' => 0, 'status' => 1, 'internetState' => 1, 'ip' => '203.0.113.4', 'portDesc' => 'DSL', 'rxRate' => 7906, 'txRate' => 30, 'poe' => false]
        ];
        $Load = ['data' => [['mac' => 'AA-BB-CC-00-00-01', 'ispInfo' => ['ispArr' => [['port' => 4, 'downloadPercent' => 61.8, 'uploadPercent' => 0.6]]]]]];
        $List = DeviceData::GatewayPortList($Ports, $Details, $Info, $Wan, $Load, 'AA-BB-CC-00-00-01');
        $ByPort = array_column($List, null, 'port');
        $this->assertSame([1, 2, 3, 4, 5, 6, 12], array_column($List, 'port'));
        $this->assertSame(['wan', 'lan', 'lan', 'wan', 'lan', 'lan', 'usb'], array_column($List, 'kind'));
        // WAN: Link aus wan-status, ohne Link keine Geschwindigkeit und leere IP
        $this->assertFalse($ByPort[1]['link']);
        $this->assertNull($ByPort[1]['speed']);
        $this->assertSame('', $ByPort[1]['ip']);
        $this->assertTrue($ByPort[4]['link']);
        $this->assertTrue($ByPort[4]['internet']);
        $this->assertSame(100, $ByPort[4]['speed']);
        $this->assertSame('DSL', $ByPort[4]['desc']);
        $this->assertEqualsWithDelta(64.77, $ByPort[4]['rx'], 0.001);
        $this->assertSame(61.8, $ByPort[4]['loadDown']);
        // LAN: Omada-Gerät aus downlinkList = Link; ohne Gerät 10 Mbit/s halb ohne Verkehr = kein Link, sonst Link
        $this->assertTrue($ByPort[2]['link']);
        $this->assertSame('Switch A', $ByPort[2]['device']);
        $this->assertSame(10000, $ByPort[2]['speed']);
        $this->assertSame(2, $ByPort[2]['phys']);
        $this->assertFalse($ByPort[3]['link']);
        $this->assertTrue($ByPort[5]['link']);
        $this->assertSame(1000, $ByPort[5]['speed']);
        $this->assertNull($ByPort[5]['device']);
        $this->assertArrayNotHasKey('internet', $ByPort[5]);
        // Konfiguration: gesperrt und PoE nur, wenn gemeldet; ohne Eintrag unbekannt (null)
        $this->assertFalse($ByPort[6]['enable']);
        $this->assertTrue($ByPort[6]['poe']);
        $this->assertTrue($ByPort[2]['enable']);
        $this->assertNull($ByPort[5]['enable']);
        $this->assertFalse($ByPort[4]['poe']);
        $this->assertFalse($ByPort[12]['link']);
        // PoE schaltbar nur mit poeMode in der Konfiguration (wan-status poe false reicht nicht), USB nie schaltbar
        $this->assertTrue($ByPort[6]['poePort']);
        $this->assertFalse($ByPort[4]['poePort']);
        $this->assertNull($ByPort[12]['enable']);
        // Link-Variablen nur für LAN-Ports
        $Values = DeviceData::GatewayPortValues($List, [Property::PortLink => true]);
        $this->assertSame(['Port2Link', 'Port3Link', 'Port5Link', 'Port6Link'], array_keys($Values));
        $this->assertTrue($Values['Port2Link'][2]);
        $this->assertFalse($Values['Port3Link'][2]);
        // Geschwindigkeit als Rohwert für WAN und LAN (ohne USB), ohne Link 0 (der Controller meldet dort 1)
        $Values = DeviceData::GatewayPortValues($List, [Property::PortSpeed => true]);
        $this->assertSame(['Port1Speed' => 0, 'Port2Speed' => 5, 'Port3Speed' => 0, 'Port4Speed' => 2, 'Port5Speed' => 3, 'Port6Speed' => 0], array_map(fn ($Value) => $Value[2], $Values));
        // Ohne gewählte Option keine Variablen
        $this->assertSame([], DeviceData::GatewayPortValues($List, []));
        // Schalter: Port aktiv nur mit status in der Konfiguration, PoE nur mit poeMode, Internetverbindung nur für WAN mit internetState
        $Values = DeviceData::GatewayPortValues($List, [Property::PortSwitch => true, Property::PortPoeSwitch => true, Property::PortInternetSwitch => true]);
        $this->assertSame(['Port1Enable', 'Port1Internet', 'Port2Enable', 'Port4Internet', 'Port6Enable', 'Port6PoeEnable'], array_keys($Values));
        $this->assertFalse($Values['Port6Enable'][2]);
        $this->assertTrue($Values['Port6PoeEnable'][2]);
        $this->assertFalse($Values['Port1Internet'][2]);
        $this->assertTrue($Values['Port4Internet'][2]);
        $this->assertSame([], DeviceData::GatewayPortList([], $Details, $Info, $Wan, $Load, 'AA-BB-CC-00-00-01'));
    }

    public function testGatewayPortListWithoutPortDetails(): void
    {
        // Ältere Gateway-Firmware ohne port-details (-1600, Werte erfunden): WAN aus wan-status, LAN unbekannt
        $Ports = [
            ['port' => 1, 'name' => 'SFP+ WAN1', 'type' => 3, 'physicalType' => 2, 'mode' => -1],
            ['port' => 4, 'name' => 'WAN/LAN4', 'type' => 1, 'physicalType' => 0, 'mode' => 0],
            ['port' => 5, 'name' => 'WAN/LAN5', 'type' => 1, 'physicalType' => 0, 'mode' => 1]
        ];
        $Wan = [['port' => 4, 'status' => 1, 'internetState' => 1, 'speed' => 3, 'duplex' => 2, 'ip' => '203.0.113.3']];
        $List = DeviceData::GatewayPortList($Ports, null, [], $Wan, [], 'AA-BB-CC-DD-EE-FF');
        $ByPort = array_column($List, null, 'port');
        $this->assertTrue($ByPort[4]['link']);
        $this->assertSame(1000, $ByPort[4]['speed']);
        $this->assertSame(2, $ByPort[4]['duplex']);
        $this->assertNull($ByPort[5]['link']);
        $this->assertNull($ByPort[5]['speed']);
        // Unbekannter Link legt keine Link-Variable an
        $Values = DeviceData::GatewayPortValues($List, [Property::PortLink => true]);
        $this->assertSame([], $Values);
        $this->assertSame(['Port1Speed', 'Port4Speed'], array_keys(DeviceData::GatewayPortValues([['port' => 1, 'kind' => 'wan', 'link' => false, 'code' => 0], $ByPort[4], $ByPort[5]], [Property::PortSpeed => true])));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('PortNameCases')]
    public function testPortNamePattern(array $Options, array $Expected): void
    {
        $Names = [];
        foreach (['Kamera', 'Port5', ''] as $PortName) {
            foreach (['%s aktiv' => true, '%s PoE' => false] as $Label => $IsActive) {
                $Names[] = PortName::Build($Label, $IsActive, 5, $PortName, $Options + Property::NameOptions);
            }
        }
        $this->assertSame($Expected, $Names);
    }

    public static function PortNameCases(): array
    {
        // Je Fall: Port „Kamera“, Port „Port5“ (Standardname des Controllers, gilt als Portname), Port ohne Namen
        return [
            'Standard'    => [[], ['Kamera', 'Kamera PoE', 'Port5', 'Port5 PoE', 'Port 5', 'Port 5 PoE']],
            'Nummer'      => [[Property::NameNumber => true], ['5 Kamera', '5 Kamera PoE', '5 Port5', '5 Port5 PoE', 'Port 5', 'Port 5 PoE']],
            'Präfix Port' => [[Property::NamePrefix => 'Port ', Property::NameNumber => true], ['Port 5 Kamera', 'Port 5 Kamera PoE', 'Port 5 Port5', 'Port 5 Port5 PoE', 'Port 5', 'Port 5 PoE']],
            'mit aktiv'   => [[Property::NameOmitActive => false], ['Kamera aktiv', 'Kamera PoE', 'Port5 aktiv', 'Port5 PoE', 'Port 5 aktiv', 'Port 5 PoE']],
            'ohne Typ'    => [[Property::NameType => false], ['Kamera', 'Kamera', 'Port5', 'Port5', 'Port 5', 'Port 5 PoE']],
            'Suffix'      => [[Property::NameSuffix => ' (Keller)'], ['Kamera (Keller)', 'Kamera PoE (Keller)', 'Port5 (Keller)', 'Port5 PoE (Keller)', 'Port 5 (Keller)', 'Port 5 PoE (Keller)']]
        ];
    }

    public function testRenamePortVariables(): void
    {
        IPS\Kernel::reset();
        $Writer = new class() {
            use Omada\VariableWriter {
                WriteValues as public;
            }
            public ?string $Name = null;
            public bool $Rename = false;
            public array $IDs = [];
            public array $Written = [];

            protected function VariableDefinitions(): array
            {
                return Variables::Definitions;
            }

            protected function PortName(int $Port): ?string
            {
                return $this->Name;
            }

            protected function RenameVariables(): bool
            {
                return $this->Rename;
            }

            private function FindIDForIdent(string $Ident): int
            {
                return $this->IDs[$Ident] ?? 0;
            }

            private function Translate(string $Text): string
            {
                return $Text;
            }

            private function SendDebug(string $Message, mixed $Data, int $Format): void
            {
            }

            private function EnableAction(string $Ident): void
            {
            }

            private function SetValue(string $Ident, mixed $Value): void
            {
                $this->Written[$Ident] = $Value;
            }

            private function RegisterVariableBoolean(string $Ident, string $Name, array $Presentation, int $Position): void
            {
                // Wie Symcon: Der Name gilt nur beim Anlegen.
                if (!isset($this->IDs[$Ident])) {
                    $this->IDs[$Ident] = IPS_CreateVariable(VARIABLETYPE_BOOLEAN);
                    IPS_SetName($this->IDs[$Ident], $Name);
                }
            }
        };
        $Values = ['Port5Enable' => [Variables::PortEnable, 5, true], 'Port5PoeEnable' => [Variables::PortPoeEnable, 5, true]];
        $Names = fn (): array => array_map('IPS_GetName', array_values($Writer->IDs));

        // Portname noch unbekannt: nichts anlegen
        $Writer->WriteValues($Values);
        $this->assertSame([], $Writer->IDs);

        // Neue Variablen nach dem Portnamen, auch bei ausgeschalteter Option
        $Writer->Name = 'Port5';
        $Writer->WriteValues($Values);
        $this->assertSame(['Port5', 'Port5 PoE'], $Names());

        // Option aus: kein Name wird geändert
        $Writer->Name = 'Kamera';
        IPS_SetName($Writer->IDs['Port5Enable'], 'Mein Tor');
        $Writer->WriteValues($Values);
        $this->assertSame(['Mein Tor', 'Port5 PoE'], $Names());

        // Option an: alle folgen dem Portnamen, auch selbst benannte
        $Writer->Rename = true;
        $Writer->WriteValues($Values);
        $this->assertSame(['Kamera', 'Kamera PoE'], $Names());

        // Portname (nach „Übernehmen“) unbekannt: Name bleibt, Wert wird geschrieben
        $Writer->Name = null;
        $Writer->WriteValues(['Port5Enable' => [Variables::PortEnable, 5, false]]);
        $this->assertSame(['Kamera', 'Kamera PoE'], $Names());
        $this->assertFalse($Writer->Written['Port5Enable']);
    }

    public function testNamePanel(): void
    {
        $Default = array_keys(Property::NameOptions);
        foreach (['Omada Switch', 'Omada Switch ES', 'Omada Gateway'] as $Module) {
            $Elements = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/form.json'), true)['elements'];
            $Panel = array_pop($Elements);
            // Letztes Element, zugeklappt; der Umbenennen-Schalter steht nur im Panel
            $this->assertSame(['ExpansionPanel', Property::NamePanel], [$Panel['type'], $Panel['name']], $Module);
            $this->assertArrayNotHasKey('expanded', $Panel, $Module);
            $this->assertNotContains(Property::RenameVariables, array_column($Elements, 'name'), $Module);
            $this->assertSame([Property::RenameVariables, ...$Default, Property::NamePreview], array_column($Panel['items'], 'name'), $Module);
            $Texts = ['Example: port 7 with the name "Camera" becomes:', 'Camera', 'Port 8 without a name becomes:', $Panel['caption']];
            foreach ($Panel['items'] as $Item) {
                if (in_array($Item['name'] ?? '', $Default, true)) {
                    foreach ($Default as $Option) {
                        $this->assertStringContainsString("'" . $Option . "' => \$" . $Option, $Item['onChange'], $Module);
                    }
                }
                if ($Item['caption'] !== '') {
                    $Texts[] = $Item['caption'];
                }
            }
            $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            foreach ($Texts as $Text) {
                $this->assertArrayHasKey($Text, $Locale, $Module);
            }
        }
        // Jede Port-Variable hat eine Beschriftung aus Platzhalter und Typ
        foreach (Variables::Definitions as $Template => $Definition) {
            if (str_starts_with($Template, 'Port%d')) {
                $this->assertStringStartsWith('%s ', $Definition[Definition::Name], $Template);
            }
        }
    }

    public function testQueryNowButton(): void
    {
        foreach (['Omada AP', 'Omada Switch', 'Omada Switch ES'] as $Module) {
            $Button = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/form.json'), true)['actions'][0];
            $this->assertSame(['Query now', 'OMADA_Update($id);'], [$Button['caption'], $Button['onClick']], $Module);
            $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            $this->assertArrayHasKey('Query now', $Locale, $Module);
            $this->assertArrayHasKey('Device not found on the controller', $Locale, $Module);
        }
    }

    public function testPortTileTexts(): void
    {
        // Jeder Text der Kachel-Skripte (Modul und gemeinsame Port-Anzeige) steht in TileTexts des Moduls und ist übersetzt
        $Modules = [
            'Omada Gateway'   => ['gateway.js', 'Omada Gateway/module.php'],
            'Omada Switch'    => ['switch.js', 'libs/OmadaDevice.php'],
            'Omada Switch ES' => ['switch.js', 'libs/OmadaDevice.php']
        ];
        foreach ($Modules as $Module => [$Script, $Source]) {
            $Scripts = file_get_contents(__DIR__ . '/../libs/tile/' . $Script);
            $Shared = file_get_contents(__DIR__ . '/../libs/tile/ports.js');
            preg_match_all("/OT\\.[TF]\\('([^']+)'/", $Scripts . $Shared, $Match);
            $this->assertSame(1, preg_match('/const TileTexts = \[(.*?)\];/s', file_get_contents(__DIR__ . '/../' . $Source), $Const));
            preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $Const[1], $Items);
            $Keys = $Items[1];
            $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            foreach (array_unique($Match[1]) as $Text) {
                $this->assertContains($Text, $Keys, $Module . ' TileTexts: ' . $Text);
            }
            foreach ($Keys as $Text) {
                $this->assertArrayHasKey($Text, $Locale, $Module . ' locale: ' . $Text);
            }
        }
    }

    public function testSwitchPortInfo(): void
    {
        // Ports 1, 4 und 5 wie live am ES206GP (Port 5 ohne Link meldet linkSpeed 1 und duplex 1), LAG 9/10 nach Doku
        $Mac = '02-00-00-00-00-01';
        $Ports = [
            ['port' => 1, 'switchMac' => $Mac, 'type' => 1, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 2, 'duplex' => 2]],
            ['port' => 4, 'switchMac' => $Mac, 'type' => 1, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 3, 'duplex' => 2]],
            ['port' => 5, 'switchMac' => $Mac, 'type' => 2, 'portStatus' => ['linkStatus' => 0, 'linkSpeed' => 1, 'duplex' => 1]],
            ['port' => 9, 'switchMac' => $Mac, 'type' => 3, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 5, 'duplex' => 2], 'lagSetting' => ['id' => 2, 'ports' => [10, 9], 'lagType' => 2]],
            // Mitglied ohne Portliste, Nummer nur im alten Feld
            ['port' => 10, 'switchMac' => $Mac, 'type' => 3, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 5, 'duplex' => 2], 'lagSetting' => ['lagId' => 2]],
            ['port' => 11, 'switchMac' => $Mac],
            // Anderer Switch der Site
            ['port' => 1, 'switchMac' => '02-00-00-00-00-02', 'type' => 3, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 5, 'duplex' => 2]]
        ];
        $Info = DeviceData::SwitchPortInfo($Ports, $Mac);
        $this->assertSame([1, 4, 5, 9, 10, 11], array_keys($Info));
        $this->assertSame(['code' => 2, 'speed' => 100, 'duplex' => 2, 'phys' => 0, 'lag' => null, 'lagPorts' => [], 'lagType' => null], $Info[1]);
        $this->assertSame(1000, $Info[4]['speed']);
        // Ohne Link keine Geschwindigkeit und kein Halbduplex
        $this->assertSame([null, null, 3], [$Info[5]['speed'], $Info[5]['duplex'], $Info[5]['phys']]);
        $this->assertSame(['code' => 5, 'speed' => 10000, 'duplex' => 2, 'phys' => 1, 'lag' => 2, 'lagPorts' => [9, 10], 'lagType' => 2], $Info[9]);
        $this->assertSame([2, [9, 10], null], [$Info[10]['lag'], $Info[10]['lagPorts'], $Info[10]['lagType']]);
        // Fehlende Angaben bleiben unbekannt
        $this->assertSame([null, null, null], [$Info[11]['speed'], $Info[11]['duplex'], $Info[11]['phys']]);
        $this->assertSame([], DeviceData::SwitchPortInfo([], $Mac));
        // Variablen: Rohwert, ohne Link 0 (gemeldet wird 1), unbekannt legt keine an
        $Values = DeviceData::PortSpeedValues($Info);
        $this->assertSame(['Port1Speed' => 2, 'Port4Speed' => 3, 'Port5Speed' => 0, 'Port9Speed' => 5, 'Port10Speed' => 5], array_map(fn ($Value) => $Value[2], $Values));
    }

    public function testPortSpeedPresentationMatchesTile(): void
    {
        // Je Rohwert ein Intervall, Text wie OT.speed (tile.js), Farbe wie P.slow (ports.js): unter 1 Gbit/s orange
        $Intervals = array_column(Variables::Definitions[Variables::PortSpeed][Definition::Presentation]['INTERVALS'], null, 'IntervalMinValue');
        $this->assertSame(array_merge([0], array_keys(Omada\Api\Protocol::LinkSpeeds)), array_keys($Intervals));
        foreach (Omada\Api\Protocol::LinkSpeeds as $Code => $Speed) {
            $this->assertSame($Code, $Intervals[$Code]['IntervalMaxValue']);
            $this->assertSame($Speed < 1000 ? $Speed . ' Mbit/s' : $Speed / 1000 . ' Gbit/s', $Intervals[$Code]['ConstantValue']);
            $this->assertSame($Speed < 1000 ? $Intervals[1]['ColorValue'] : $Intervals[3]['ColorValue'], $Intervals[$Code]['ColorValue']);
        }
    }

    public function testSwitchPortInfoRealLag(): void
    {
        // Werte wie vom TL-SG3210XHP-M2 gemeldet: 2,5G-Port, Port ohne Link, LAG aus zwei SFP+-Ports; dazu 10M Halbduplex vom SG3452X
        $Mac = '02-00-00-00-00-01';
        $Lag = ['id' => 1, 'lagId' => 1, 'ports' => [9, 10], 'lagType' => 4];
        $Info = DeviceData::SwitchPortInfo([
            ['port' => 1, 'switchMac' => $Mac, 'type' => 1, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 4, 'duplex' => 2]],
            ['port' => 7, 'switchMac' => $Mac, 'type' => 1, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 1, 'duplex' => 1]],
            ['port' => 8, 'switchMac' => $Mac, 'type' => 1, 'portStatus' => ['linkStatus' => 0, 'linkSpeed' => 0, 'duplex' => 0]],
            ['port' => 9, 'switchMac' => $Mac, 'type' => 3, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 5, 'duplex' => 2], 'lagSetting' => $Lag],
            ['port' => 10, 'switchMac' => $Mac, 'type' => 3, 'portStatus' => ['linkStatus' => 1, 'linkSpeed' => 5, 'duplex' => 2], 'lagSetting' => $Lag]
        ], $Mac);
        $this->assertSame(2500, $Info[1]['speed']);
        $this->assertSame([10, 1], [$Info[7]['speed'], $Info[7]['duplex']]);
        $this->assertSame([null, null], [$Info[8]['speed'], $Info[8]['duplex']]);
        foreach ([9, 10] as $Port) {
            $this->assertSame(['code' => 5, 'speed' => 10000, 'duplex' => 2, 'phys' => 1, 'lag' => 1, 'lagPorts' => [9, 10], 'lagType' => 4], $Info[$Port]);
        }
    }

    public function testLinkChanged(): void
    {
        $this->assertTrue(DeviceData::LinkChanged([1 => ['link' => true]], [1 => ['link' => false]]));
        $this->assertFalse(DeviceData::LinkChanged([1 => ['link' => true]], [1 => ['link' => true], 2 => ['link' => true]]));
        $this->assertFalse(DeviceData::LinkChanged([], [1 => ['link' => true]]));
    }

    public function testTileSwitchesUseVariableAction(): void
    {
        // Kachel-Schalter für Statusvariablen nur über OT.vact (Aktion TileVariable führt die Aktion der Variable aus),
        // nie mit dem Ident der Variable direkt (würde eine eigene Aktion des Nutzers umgehen)
        foreach (glob(__DIR__ . '/../libs/tile/*.js') as $File) {
            $Script = file_get_contents($File);
            $this->assertSame(0, preg_match("/data-act=\"' \\+ OT\\.esc\\(/", $Script), basename($File) . ': data-act mit Variablen-Ident');
        }
        $this->assertStringContainsString('data-act="TileVariable"', file_get_contents(__DIR__ . '/../libs/tile/tile.js'));
        // Ohne Variable liefert der Switch nur den Zustand: kein Ident, nicht schaltbar
        $this->assertStringContainsString("['ident' => '', 'value' => \$Value, 'action' => false]", file_get_contents(__DIR__ . '/../libs/OmadaDevice.php'));
        // Die Kachel-Aktion schaltet über RequestAction auf die Variable
        $this->assertStringContainsString('\\RequestAction($this->GetIDForIdent($Ident), $Data[\'value\']);', file_get_contents(__DIR__ . '/../libs/OmadaTile.php'));
    }

    public function testClientDetails(): void
    {
        $Clients = [
            ['mac' => 'aa-bb-cc-00-00-01', 'name' => 'Handy', 'wireless' => true, 'apName' => 'EAP Flur', 'ssid' => 'Home', 'radioId' => 1, 'rssi' => -61, 'uptime' => 300, 'active' => true],
            ['mac' => 'AA-BB-CC-00-00-02', 'name' => 'TV', 'wireless' => false, 'switchName' => 'Switch Keller', 'port' => 3, 'uptime' => 7200, 'active' => true],
            ['mac' => 'AA-BB-CC-00-00-03', 'name' => 'Anderer', 'wireless' => false, 'active' => true]
        ];
        $Values = Omada\Clients\ClientDetails::Values($Clients, ['AA-BB-CC-00-00-01', 'AA-BB-CC-00-00-02', 'AA-BB-CC-00-00-09'], 10000);
        $this->assertSame(['AA-BB-CC-00-00-01', 'AA-BB-CC-00-00-02'], array_keys($Values));
        $this->assertSame(-61, $Values['AA-BB-CC-00-00-01']['rssi']);
        $this->assertSame(9700, $Values['AA-BB-CC-00-00-01']['since']);
        $this->assertSame('EAP Flur · Home · 5 GHz', Omada\Clients\ClientDetails::ConnectionText($Values['AA-BB-CC-00-00-01'], 'Port %d'));
        $this->assertSame('Switch Keller · Port 3', Omada\Clients\ClientDetails::ConnectionText($Values['AA-BB-CC-00-00-02'], 'Port %d'));
        $this->assertNull($Values['AA-BB-CC-00-00-02']['rssi']);
        $this->assertSame(['ClientConnectionAABBCC000001', 'ClientSignalAABBCC000001', 'ClientOnlineSinceAABBCC000001'], Omada\Clients\ClientDetails::Idents('aa:bb:cc:00:00:01'));
        $this->assertTrue(Omada\Clients\ClientDetails::IsDetailIdent('ClientSignalAABBCC000001'));
        $this->assertFalse(Omada\Clients\ClientDetails::IsDetailIdent('PresenceAABBCC000001'));
    }

    public function testFirmwareValues(): void
    {
        // Live 2026-12-02 (SwitchGarten): Update verfügbar
        $Values = DeviceData::FirmwareValues(['curFwVer' => '1.0.5 Build 20260325 Rel.31583', 'lastFwVer' => '1.0.7 Build 20260718 Rel.11174', 'fwReleaseLog' => '…']);
        $this->assertSame('1.0.7 Build 20260718 Rel.11174', $Values[Variables::FirmwareLatest][2]);
        $this->assertTrue($Values[Variables::FirmwareUpdate][2]);
        $this->assertFalse(DeviceData::FirmwareValues(['curFwVer' => '1.0.7', 'lastFwVer' => '1.0.7'])[Variables::FirmwareUpdate][2]);
        $this->assertSame([], DeviceData::FirmwareValues([]));
    }

    public function testPortStateAndOptions(): void
    {
        $Values = DeviceData::SwitchValues(self::Switch, true);
        $State = DeviceData::UpdatePortState([], $Values);
        $this->assertTrue($State[1]['link']);
        $this->assertEqualsWithDelta(5.7, $State[1]['poe'], 0.001);
        $this->assertSame(3.481, $State[1]['rx']);
        $this->assertFalse($State[5]['link']);
        $State = DeviceData::UpdatePortState($State, ['Port1PoeEnable' => [Variables::PortPoeEnable, 1, false], 'Port1Enable' => [Variables::PortEnable, 1, true]]);
        $this->assertFalse($State[1]['poeEnable']);
        $this->assertTrue($State[1]['link'], 'vorhandene Werte bleiben erhalten');
        // Ohne Optionen keine Portvariablen, Gerätewerte bleiben
        $None = DeviceData::FilterPortValues($Values, []);
        $this->assertArrayNotHasKey('Port1Link', $None);
        $this->assertArrayNotHasKey('Port1Rx', $None);
        $this->assertArrayHasKey(Variables::PoePower, $None);
        $Link = DeviceData::FilterPortValues($Values, [Omada\Device\Property::PortLink => true]);
        $this->assertArrayHasKey('Port1Link', $Link);
        $this->assertArrayNotHasKey('Port1Poe', $Link);
        // Jede Vorlage einer Option ist eine Portvariable
        foreach (Omada\Device\Property::PortOptions as $Templates) {
            foreach ($Templates as $Template) {
                $this->assertArrayHasKey($Template, Variables::Definitions);
            }
        }
    }

    public function testPortOptionsInSwitchForms(): void
    {
        foreach (['Omada Switch', 'Omada Switch ES'] as $Module) {
            $Form = json_encode(json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/form.json'), true)['elements']);
            foreach (array_keys(Omada\Device\Property::PortOptions) as $Option) {
                $this->assertStringContainsString('"name":"' . $Option . '"', $Form, $Module . ': ' . $Option);
            }
        }
    }

    public function testPoeRecoveryError(): void
    {
        // Live-Antwort (Port mit Namen)
        $this->assertNull(DeviceData::PoeRecoveryError(['process' => 1, 'deviceResult' => ['mac' => 'A8-29-48-00-00-01', 'status' => 0, 'successPorts' => ['EAP Garten'], 'failPorts' => [], 'selectPorts' => ['EAP Garten']]]));
        $this->assertSame('not supported', DeviceData::PoeRecoveryError(['deviceResult' => ['status' => 1, 'failPorts' => ['EAP Garten' => 'not supported']]]));
        $this->assertSame('failed', DeviceData::PoeRecoveryError(['deviceResult' => ['status' => 1, 'failPorts' => []]]));
        $this->assertNull(DeviceData::PoeRecoveryError(null));
    }

    public function testPortConfigOnlyForPoePorts(): void
    {
        $this->assertSame([1], DeviceData::PoePorts(self::Switch));
        $Info = ['portList' => [
            ['port' => 1, 'name' => 'Kamera', 'profileId' => 'p1', 'poeMode' => 0],
            ['port' => 5, 'name' => 'Port5', 'profileId' => 'p1', 'poeMode' => 1]
        ]];
        $Config = DeviceData::PortConfig($Info, [1]);
        $this->assertSame([1 => 'p1', 5 => 'p1'], $Config['Profiles']);
        $this->assertSame([1 => 'Kamera', 5 => 'Port5'], $Config['Names']);
        $this->assertSame([1, 5], DeviceData::SwitchPorts(self::Switch));
        $this->assertSame(['Port1PoeEnable'], array_keys($Config['Values']));
        $this->assertFalse($Config['Values']['Port1PoeEnable'][2]);
        $this->assertSame(['profileId' => 'p1', 'profileOverrideEnable' => true, 'poe' => 1], DeviceData::PoeBody('p1', true));
    }

    public function testClientValues(): void
    {
        $Clients = [
            ['mac' => '01', 'wireless' => true, 'apMac' => '20-23-51-00-00-02', 'radioId' => 0, 'active' => true],
            ['mac' => '02', 'wireless' => true, 'apMac' => '20-23-51-00-00-02', 'radioId' => 1, 'active' => true],
            ['mac' => '03', 'wireless' => true, 'apMac' => '20-23-51-00-00-02', 'radioId' => 1, 'active' => false],
            ['mac' => '04', 'wireless' => false, 'switchMac' => 'A8-29-48-00-00-01', 'active' => true, 'guest' => true]
        ];
        $Values = DeviceData::ClientValues($Clients, '20-23-51-00-00-02', ['2g', '5g']);
        $this->assertSame(2, $Values[Variables::Clients][2]);
        $this->assertSame(1, $Values['Radio2gClients'][2]);
        $this->assertSame(1, $Values['Radio5gClients'][2]);
        $this->assertArrayNotHasKey('Radio6gClients', $Values);
        $this->assertSame(1, DeviceData::ClientValues($Clients, 'a8-29-48-00-00-01', [])[Variables::Clients][2]);
        $this->assertSame([ClientVariables::Online => 3, ClientVariables::Wireless => 2, ClientVariables::Wired => 1, ClientVariables::Guests => 1], ClientVariables::Count($Clients));
    }

    public function testPortEnableAndProtection(): void
    {
        $Config = DeviceData::PortConfig(['portList' => [
            ['port' => 1, 'profileId' => 'p', 'poeMode' => 1, 'status' => 1, 'lagPort' => false],
            ['port' => 5, 'profileId' => 'p', 'poeMode' => 1, 'status' => 0, 'lagPort' => false],
            ['port' => 7, 'profileId' => 'p', 'status' => 1, 'lagPort' => true]
        ]], [1]);
        $this->assertTrue($Config['Values']['Port1Enable'][2]);
        $this->assertFalse($Config['Values']['Port5Enable'][2]);
        // LAG-Ports: status laut Doku ungültig
        $this->assertArrayNotHasKey('Port7Enable', $Config['Values']);
        $this->assertSame([7], $Config['Lag']);
        $Topology = [
            'topologyNodes' => [
                ['type' => 'switch', 'mac' => 'A8-29-48-00-00-01'],
                ['type' => 'omada controller', 'mac' => '00-0C-29-00-00-02', 'wiredUpLink' => ['upLinkPort' => ['port' => 6]]],
                ['type' => 'ap', 'mac' => '20-23-51-00-00-03', 'wiredUpLink' => ['upLinkPort' => ['port' => 4]]]
            ],
            'topologyEdges' => [
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => '00-0C-29-00-00-02'],
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => '20-23-51-00-00-03']
            ]
        ];
        $this->assertSame([6], DeviceData::ControllerPorts($Topology, 'a8-29-48-00-00-01'));
        $this->assertSame([], DeviceData::ControllerPorts($Topology, '20-23-51-00-00-03'));
        $this->assertSame([8, 10], DeviceData::ParsePorts(' 8, 10;8 '));
        $this->assertSame([], DeviceData::ParsePorts(''));
    }

    public function testLedAndApClients(): void
    {
        $this->assertSame(0, DeviceData::LedValues(['ledSetting' => 0])[Variables::Led][2]);
        $this->assertSame([], DeviceData::LedValues(['ledSetting' => 7]));
        $this->assertSame([], DeviceData::LedValues([]));
        $Clients = [
            ['mac' => '94-7B-AE-00-00-01', 'name' => 'Handy', 'wireless' => true, 'apMac' => '98-BA-5F-00-00-02', 'radioId' => 0, 'ssid' => 'Home', 'rssi' => -60, 'signalLevel' => 75, 'rxRate' => 150000, 'uptime' => 18, 'active' => true],
            ['mac' => '94-7B-AE-00-00-03', 'name' => 'Anderer AP', 'wireless' => true, 'apMac' => '98-BA-5F-00-00-09', 'radioId' => 1, 'active' => true],
            ['mac' => '94-7B-AE-00-00-04', 'name' => 'Kabel', 'wireless' => false, 'switchMac' => '98-BA-5F-00-00-02', 'active' => true]
        ];
        $List = DeviceData::ApClients($Clients, '98-ba-5f-00-00-02');
        $this->assertCount(1, $List);
        $this->assertSame(['name' => 'Handy', 'mac' => '94-7B-AE-00-00-01', 'band' => '2.4 GHz', 'ssid' => 'Home', 'rssi' => -60, 'signal' => 75, 'rate' => 150.0, 'uptime' => 18, 'guest' => false], $List[0]);
    }

    public function testClientLists(): void
    {
        $Online = ClientList::Online([
            ['mac' => 'b8-83-03-3f-ad-1f', 'name' => 'Zeta', 'wireless' => false, 'switchName' => 'SW', 'port' => 6, 'active' => true, 'blockDisable' => true],
            ['mac' => '00-07-5F-7A-5B-2F', 'name' => '00-07-5F-7A-5B-2F', 'wireless' => false, 'active' => true],
            ['mac' => '94-7B-AE-C5-66-46', 'name' => 'alpha', 'wireless' => true, 'apName' => 'EAP', 'radioId' => 1, 'ssid' => 'Home', 'signalLevel' => 75, 'rssi' => -60, 'uptime' => 18, 'active' => true],
            ['mac' => 'kaputt', 'name' => 'X', 'active' => true]
        ]);
        $this->assertSame(['alpha', 'Zeta', '00-07-5F-7A-5B-2F'], array_column($Online, 'name'));
        $this->assertSame('5 GHz', $Online[0]['band']);
        $this->assertTrue($Online[0]['blockable']);
        $this->assertSame(['SW', 6, false], [$Online[1]['device'], $Online[1]['port'], $Online[1]['blockable']]);
        $this->assertSame([['name' => 'TV', 'mac' => '11-22-33-44-55-66']], ClientList::Blocked([['mac' => '11:22:33:44:55:66', 'name' => 'TV']]));
    }

    /**
     * Die Konsole speichert Spalten ohne "edit" nur mit "save": true. Fehlt die MAC in der Eigenschaft,
     * erkennt das Modul keinen überwachten Client mehr.
     */
    public function testTrackedListSavesKeyColumns(): void
    {
        $Form = json_decode(file_get_contents(dirname(__DIR__) . '/Omada Clients/form.json'), true);
        $List = array_values(array_filter($Form['elements'], fn ($E) => ($E['name'] ?? '') === 'Tracked'))[0];
        $Saved = [];
        foreach ($List['columns'] as $Column) {
            if (isset($Column['edit']) || ($Column['save'] ?? false) === true) {
                $Saved[] = $Column['name'];
            }
        }
        foreach ([\Omada\Clients\Row::MAC, \Omada\Clients\Row::Name, \Omada\Clients\Row::Track] as $Name) {
            $this->assertContains($Name, $Saved, 'Column ' . $Name . ' is not saved');
        }
    }

    public function testPresence(): void
    {
        $this->assertSame('B8-83-03-3F-AD-1F', Presence::NormalizeMac('b8:83:03:3f:ad:1f'));
        $this->assertSame('', Presence::NormalizeMac('B8-83-03'));
        $this->assertSame('PresenceB883033FAD1F', Presence::Ident('B8-83-03-3F-AD-1F'));
        $Tracked = Presence::TrackedClients(json_encode([
            ['MAC' => 'b8:83:03:3f:ad:1f', 'Name' => 'Handy', 'Track' => true],
            ['MAC' => '11-22-33-44-55-66', 'Name' => 'TV', 'Track' => false],
            ['MAC' => 'kaputt', 'Name' => 'X', 'Track' => true]
        ]));
        $this->assertSame(['B8-83-03-3F-AD-1F' => 'Handy'], $Tracked);
        $this->assertSame([], Presence::TrackedClients(''));
        $this->assertTrue(Presence::IsComplete(json_encode([['MAC' => 'b8:83:03:3f:ad:1f', 'Track' => false]])));
        $this->assertTrue(Presence::IsComplete('[]'));
        $this->assertTrue(Presence::IsComplete(''));
        // So speicherte die Konsole die Liste ohne "save" an den Spalten: nur Track
        $this->assertFalse(Presence::IsComplete(json_encode([['Track' => true], ['Track' => false]])));
        $this->assertFalse(Presence::IsComplete('kaputt'));
        $Online = [
            ['mac' => 'B8-83-03-3F-AD-1F', 'active' => true],
            ['mac' => 'AA-AA-AA-AA-AA-AA', 'active' => true]
        ];
        $this->assertSame(['B8-83-03-3F-AD-1F' => true, '11-22-33-44-55-66' => false], Presence::FromOnlineList($Online, ['B8-83-03-3F-AD-1F', '11-22-33-44-55-66']));
    }

    public function testPresenceFormRows(): void
    {
        $Known = [
            ['mac' => 'AA-AA-AA-AA-AA-01', 'name' => 'Zeta', 'wireless' => true, 'apName' => 'EAP Haus', 'active' => true, 'vendor' => 'Apple'],
            ['mac' => 'AA-AA-AA-AA-AA-02', 'name' => 'alpha', 'wireless' => false, 'active' => false, 'vendor' => 'Unknown', 'deviceType' => 'Unknown'],
            ['mac' => 'AA-AA-AA-AA-AA-03', 'name' => 'Beta', 'wireless' => false, 'switchName' => 'SW', 'active' => true]
        ];
        $Tracked = ['AA-AA-AA-AA-AA-03' => 'Beta', 'AA-AA-AA-AA-AA-99' => 'Weg'];
        $Rows = Presence::FormRows($Known, $Tracked, ['Wireless' => 'WLAN', 'Wired' => 'LAN', 'Offline' => 'Offline', 'Unknown' => '?']);
        $this->assertSame(['Beta', 'Weg', 'alpha', 'Zeta'], array_column($Rows, 'Name'));
        $this->assertSame([true, true, false, false], array_column($Rows, 'Track'));
        $this->assertSame(['LAN SW', '?', 'Offline', 'WLAN EAP Haus'], array_column($Rows, 'Connection'));
        $this->assertSame('Apple', $Rows[3]['Type']);
        $this->assertSame('', $Rows[2]['Type']);
    }

    /**
     * Ersatz für POST v2 bei -1600 (Testdaten guwen 2026-12-21): Online-Clients plus bekannte Clients
     * aus insight/clients, die nicht online sind.
     */
    public function testKnownClientsFallback(): void
    {
        $Online = [
            ['mac' => 'aa-aa-aa-aa-aa-01', 'name' => 'NAS', 'wireless' => false, 'switchName' => 'SW', 'vendor' => 'Synology', 'deviceType' => 'Unknown'],
            ['mac' => 'kaputt', 'name' => 'X']
        ];
        $Known = [
            ['mac' => 'AA-AA-AA-AA-AA-01', 'name' => 'NAS alt', 'wireless' => false, 'block' => false],
            ['mac' => 'AA-AA-AA-AA-AA-02', 'name' => 'Handy', 'wireless' => true, 'block' => true],
            ['mac' => 'AA-AA-AA-AA-AA-03', 'name' => 'TV', 'wireless' => false, 'block' => false]
        ];
        $Merged = Presence::MergeKnown($Online, $Known);
        $this->assertSame(['AA-AA-AA-AA-AA-01', 'AA-AA-AA-AA-AA-02', 'AA-AA-AA-AA-AA-03'], array_column($Merged, 'mac'));
        $this->assertSame([true, false, false], array_column($Merged, 'active'));
        // Online-Einträge bleiben vollständig (Hersteller, Switch)
        $this->assertSame('NAS', $Merged[0]['name']);
        $Texts = ['Wireless' => 'WLAN', 'Wired' => 'LAN', 'Offline' => 'Offline', 'Unknown' => '?'];
        $Rows = Presence::FormRows($Merged, [], $Texts);
        $this->assertSame(['Handy', 'NAS', 'TV'], array_column($Rows, 'Name'));
        $this->assertSame(['Offline', 'LAN SW', 'Offline'], array_column($Rows, 'Connection'));
        $this->assertSame('Synology', $Rows[1]['Type']);
        // Ohne insight/clients nur die Online-Clients
        $this->assertSame(['AA-AA-AA-AA-AA-01'], array_column(Presence::MergeKnown($Online, []), 'mac'));
        $this->assertSame([['name' => 'Handy', 'mac' => 'AA-AA-AA-AA-AA-02']], ClientList::BlockedFromKnown($Known));
    }

    public function testUnsupportedClientQuery(): void
    {
        // Antwort der IO bei -1600 (Controller ohne POST v2 für Clients, Testdaten guwen 2026-12-20).
        $this->assertTrue(\Omada\Api\Protocol::IsUnsupported([\Omada\Flow::Error => 'Pfad oder API-Version wird nicht unterstützt. (-1600)', \Omada\Flow::Code => -1600]));
        $this->assertFalse(\Omada\Api\Protocol::IsUnsupported([\Omada\Flow::Error => 'Zeitüberschreitung']));
        $this->assertFalse(\Omada\Api\Protocol::IsUnsupported([\Omada\Flow::Error => 'Request rejected by controller. (400)', \Omada\Flow::Code => 400]));
        $this->assertFalse(\Omada\Api\Protocol::IsUnsupported([\Omada\Flow::Result => ['data' => []]]));
    }

    public function testPresencePresentationAndTranslations(): void
    {
        PresentationSchema::Check($this, 'Presence', VARIABLETYPE_BOOLEAN, Presence::Presentation('Absent', 'Present'));
        $Locale = json_decode(file_get_contents(__DIR__ . '/../Omada Clients/locale.json'), true)['translations']['de'];
        $Form = json_decode(file_get_contents(__DIR__ . '/../Omada Clients/form.json'), true);
        $Hint = array_values(array_filter($Form['elements'], fn ($E) => ($E['name'] ?? '') === 'OnlineOnly'))[0];
        foreach (['Absent', 'Present', 'Wireless', 'Wired', 'Offline', 'Not known to the controller', $Hint['caption']] as $Text) {
            $this->assertArrayHasKey($Text, $Locale, $Text);
        }
    }

    public function testPositionsAreUnique(): void
    {
        $Positions = [];
        foreach (array_keys(Variables::Definitions) as $Template) {
            $Arguments = [null];
            if (str_contains($Template, '%d')) {
                $Arguments = [1, 2, 48];
            } elseif (str_contains($Template, '%s')) {
                $Arguments = array_column(DeviceData::Radios, 0);
            }
            foreach ($Arguments as $Argument) {
                $Positions[Variables::Ident($Template, $Argument)] = Variables::Position($Template, $Argument);
            }
        }
        $this->assertSame(count($Positions), count(array_unique($Positions)));
    }

    public function testPresentationParametersAreValid(): void
    {
        $Definitions = Variables::Definitions;
        foreach (ClientVariables::Definitions as $Ident => [, , $Icon]) {
            $Definitions['Clients' . $Ident] = [Definition::Type => VARIABLETYPE_INTEGER, Definition::Presentation => ClientVariables::Presentation($Icon)];
        }
        foreach ($Definitions as $Ident => $Definition) {
            PresentationSchema::Check($this, (string) $Ident, $Definition[Definition::Type], $Definition[Definition::Presentation]);
        }
    }

    public function testEveryCaptionIsTranslated(): void
    {
        $Texts = [];
        foreach (Variables::Definitions as $Definition) {
            $Texts[] = $Definition[Definition::Name];
            foreach (['OPTIONS' => 'Caption', 'INTERVALS' => 'ConstantValue'] as $List => $Field) {
                foreach ($Definition[Definition::Presentation][$List] ?? [] as $Entry) {
                    $Texts[] = $Entry[$Field];
                }
            }
        }
        foreach (['Omada AP', 'Omada Switch', 'Omada Switch ES', 'Omada Gateway'] as $Module) {
            $Locale = json_decode(file_get_contents(__DIR__ . '/../' . $Module . '/locale.json'), true)['translations']['de'];
            foreach ($Texts as $Text) {
                $this->assertArrayHasKey($Text, $Locale, $Module . ': ' . $Text);
            }
        }
        $Locale = json_decode(file_get_contents(__DIR__ . '/../Omada Clients/locale.json'), true)['translations']['de'];
        foreach (ClientVariables::Definitions as [$Name]) {
            $this->assertArrayHasKey($Name, $Locale, 'Omada Clients: ' . $Name);
        }
    }

    public function testNoKernelPresentationConstantsInCode(): void
    {
        // Darstellungs-Konstanten fehlen in älteren Symcon-Versionen (Fatal Error), daher eigene Konstanten.
        foreach (array_merge(glob(__DIR__ . '/../libs/*.php'), glob(__DIR__ . '/../Omada */module.php')) as $File) {
            $this->assertDoesNotMatchRegularExpression('/VARIABLE_(PRESENTATION|TEMPLATE)_/', file_get_contents($File), $File);
        }
    }
}
