<?php

declare(strict_types=1);

use Omada\Device\Definition;
use Omada\Site\SiteData;
use Omada\Site\Variables;
use PHPUnit\Framework\TestCase;

include_once __DIR__ . '/stubs/autoload.php';
require_once __DIR__ . '/../libs/OmadaLib.php';
require_once __DIR__ . '/PresentationSchema.php';

/**
 * Tests der Site-Definitionen und -Umrechnung. Beispieldaten aus Live-Antworten (Controller 6.4.0.33).
 */
class OmadaSiteLibTest extends TestCase
{
    public function testOverviewValuesWithoutGateway(): void
    {
        $Values = SiteData::OverviewValues([
            'totalGatewayNum' => 0, 'connectedGatewayNum' => 0, 'disconnectedGatewayNum' => 0,
            'totalSwitchNum'  => 1, 'connectedSwitchNum' => 1, 'disconnectedSwitchNum' => 0,
            'totalPorts'      => 6, 'availablePorts' => 1, 'powerConsumption' => 15.1,
            'totalApNum'      => 3, 'connectedApNum' => 3, 'isolatedApNum' => 0, 'disconnectedApNum' => 0
        ]);
        $this->assertSame(3, $Values[Variables::ApsConnected][2]);
        $this->assertSame(1, $Values[Variables::FreePorts][2]);
        $this->assertSame(15.1, $Values[Variables::PoePower][2]);
        $this->assertArrayNotHasKey(Variables::GatewaysConnected, $Values);
        $this->assertArrayHasKey(Variables::GatewaysDisconnected, SiteData::OverviewValues(['totalGatewayNum' => 1, 'disconnectedGatewayNum' => 0]));
    }

    public function testAlertValuesAreReadable(): void
    {
        $Values = SiteData::AlertValues([
            'totalRows' => 4,
            'data'      => [['content' => '[ap:20-23-51-2F-18-7C] reported monitor link down.', 'time' => 1796140123450]]
        ], ['20-23-51-2F-18-7C' => 'EAP Gartenhaus']);
        $this->assertSame(4, $Values[Variables::Alerts][2]);
        $this->assertSame('EAP Gartenhaus reported monitor link down.', $Values[Variables::LastAlert][2]);
        $this->assertSame(1796140123, $Values[Variables::LastAlertTime][2]);
        // Ohne Alarme nur die Anzahl, der letzte Alarm bleibt stehen.
        $this->assertSame([Variables::Alerts], array_keys(SiteData::AlertValues(['totalRows' => 0, 'data' => []], [])));
    }

    public function testAlertListAndUnresolved(): void
    {
        $Data = [
            ['id' => 'a', 'key' => 'DEVICE_MONITOR_STATUS_LINK_DOWN', 'content' => '[ap:20-23-51-2F-18-7C] reported link down.', 'time' => 1796140123450, 'level' => 'Warning'],
            ['id' => 'b', 'key' => 'X', 'content' => 'Other.', 'time' => 1796125858187, 'level' => 'Error'],
            ['id' => 'c', 'time' => 1]
        ];
        $List = SiteData::AlertList($Data, ['20-23-51-2F-18-7C' => 'EAP Gartenhaus']);
        $this->assertCount(2, $List);
        $this->assertSame(['id' => 'a', 'time' => 1796140123, 'text' => 'EAP Gartenhaus reported link down.', 'level' => 'Warning', 'key' => 'DEVICE_MONITOR_STATUS_LINK_DOWN'], $List[0]);
        // Ungelöste werden aus der 24-h-Liste herausgenommen.
        $this->assertSame(['b'], array_column(SiteData::AlertList($Data, [], ['a']), 'id'));
        $this->assertSame(3, SiteData::UnresolvedValues(['totalRows' => 3])[Variables::AlertsUnresolved][2]);
        $this->assertSame([], SiteData::UnresolvedValues([]));
    }

    public function testSsidValues(): void
    {
        $Values = SiteData::SsidValues([
            ['ssidId' => '667ff2db4edba12d0afa5cb0', 'name' => 'DragonHouse', 'ssidEnable' => true],
            ['ssidId' => '675dbb031d43a57b997393dd', 'name' => 'DragonGuests', 'ssidEnable' => false],
            ['ssidId' => '../x', 'name' => 'Invalid', 'ssidEnable' => true]
        ]);
        $this->assertSame(['Ssid667ff2db4edba12d0afa5cb0', 'Ssid675dbb031d43a57b997393dd'], array_keys($Values));
        $this->assertSame([Variables::Ssid, '675dbb031d43a57b997393dd', false, 'DragonGuests', Variables::SsidPosition + 1], $Values['Ssid675dbb031d43a57b997393dd']);
    }

    public function testEventValuesAndNames(): void
    {
        $Names = SiteData::Names([
            ['mac' => '94-7b-ae-c5-66-46', 'name' => 'Handy'],
            ['mac' => 'B8-83-03-3F-AD-1F', 'name' => 'B8-83-03-3F-AD-1F']
        ]);
        $this->assertSame(['94-7B-AE-C5-66-46' => 'Handy'], $Names);
        $Values = SiteData::EventValues(['Text' => '[client:94-7B-AE-C5-66-46] went offline from [ap:20-23-51-2F-18-52].', 'Timestamp' => 1796151628], $Names);
        $this->assertSame('Handy went offline from [ap:20-23-51-2F-18-52].', $Values[Variables::LastEvent][2]);
        $this->assertSame(1796151628, $Values[Variables::LastEventTime][2]);
        $this->assertSame([], SiteData::EventValues([], $Names));
    }

    public function testMergeDevicesAddsMissing(): void
    {
        $Devices = SiteData::DeviceInfo([
            ['mac' => 'a8-29-48-00-00-01', 'name' => 'Switch', 'type' => 'switch', 'model' => 'ES206GP', 'status' => 1],
            ['mac' => '20-23-51-00-00-03', 'name' => 'EAP Gartenhaus', 'type' => 'ap', 'model' => 'EAP', 'status' => 0]
        ]);
        $Topology = ['nodes' => [['mac' => 'A8-29-48-00-00-01', 'name' => 'Switch', 'type' => 'switch', 'status' => null]], 'edges' => []];
        $Merged = SiteData::MergeDevices($Topology, $Devices);
        $this->assertCount(2, $Merged['nodes']);
        $this->assertSame(1, $Merged['nodes'][0]['status']);
        $this->assertSame(['20-23-51-00-00-03', 'EAP Gartenhaus', 'ap', 0, true], [$Merged['nodes'][1]['mac'], $Merged['nodes'][1]['name'], $Merged['nodes'][1]['type'], $Merged['nodes'][1]['status'], $Merged['nodes'][1]['missing']]);
        // Erneuter Abgleich: kein doppelter Knoten; ist das Gerät wieder in der Topologie, entfällt der Zusatzknoten.
        $this->assertCount(2, SiteData::MergeDevices($Merged, $Devices)['nodes']);
        $Back = ['nodes' => array_merge($Topology['nodes'], [['mac' => '20-23-51-00-00-03', 'name' => 'EAP Gartenhaus', 'type' => 'ap', 'status' => null]]), 'edges' => []];
        $Again = SiteData::MergeDevices($Back, $Devices);
        $this->assertCount(2, $Again['nodes']);
        $this->assertArrayNotHasKey('missing', $Again['nodes'][1]);
    }

    public function testHealthValues(): void
    {
        $Values = SiteData::HealthValues(['overviewSummary' => ['siteHealthScore' => 96, 'deviceHealthScore' => 100, 'clientHealthScore' => 92.4, 'wifiHealthScore' => -1, 'totalDevices' => 4]]);
        $this->assertSame(96, $Values['HealthSite'][2]);
        $this->assertSame(92, $Values['HealthClients'][2]);
        // -1 (keine Bewertung) und fehlende Werte erzeugen keine Variable
        $this->assertArrayNotHasKey('HealthWifi', $Values);
        $this->assertArrayNotHasKey('HealthWan', $Values);
        $this->assertSame([], SiteData::HealthValues([]));
    }

    public function testHasMissingUplink(): void
    {
        // Live-Fall: Wurzel-Switch ohne Uplink, Fremd-Switch mit Kante, APs mit wiredUpLink, aber ohne Kante
        $Result = [
            'topologyNodes' => [
                ['mac' => 'A8-29-48-00-00-01', 'type' => 'switch'],
                ['mac' => 'B8-83-03-00-00-02', 'type' => 'other'],
                ['mac' => '20-23-51-00-00-03', 'type' => 'ap', 'wiredUpLink' => ['upLinkPort' => ['port' => 4], 'linkSpeed' => 3]],
                ['mac' => '20-23-51-00-00-04', 'type' => 'ap', 'wiredUpLink' => ['linkSpeed' => 3]]
            ],
            'topologyEdges' => [
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => 'B8-83-03-00-00-02'],
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => '20-23-51-00-00-03']
            ]
        ];
        $this->assertTrue(SiteData::HasMissingUplink($Result));
        $Result['topologyEdges'][] = ['upLinkMac' => 'B8-83-03-00-00-02', 'downLinkMac' => '20-23-51-00-00-04'];
        $this->assertFalse(SiteData::HasMissingUplink($Result));
        $this->assertFalse(SiteData::HasMissingUplink([]));
        // Live-Fall 2: Baum zerfallen (zwei Wurzeln ohne Uplink-Angabe, Kante in falscher Richtung)
        $Split = [
            'topologyNodes' => [
                ['mac' => 'A8-29-48-00-00-01', 'type' => 'switch'],
                ['mac' => 'B8-83-03-00-00-02', 'type' => 'other'],
                ['mac' => '20-23-51-00-00-04', 'type' => 'ap']
            ],
            'topologyEdges' => [
                ['upLinkMac' => '20-23-51-00-00-04', 'downLinkMac' => 'B8-83-03-00-00-02']
            ]
        ];
        $this->assertTrue(SiteData::HasMissingUplink($Split));
        $Split['topologyEdges'] = [
            ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => 'B8-83-03-00-00-02'],
            ['upLinkMac' => 'B8-83-03-00-00-02', 'downLinkMac' => '20-23-51-00-00-04']
        ];
        $this->assertFalse(SiteData::HasMissingUplink($Split));
    }

    public function testTopology(): void
    {
        $Topology = SiteData::Topology([
            'topologyNodes' => [
                ['type' => 'switch', 'name' => 'SwitchGarten', 'mac' => 'A8-29-48-00-00-01', 'model' => 'ES206GP', 'clientCount' => 14],
                ['type' => 'other', 'name' => 'Switch Keller', 'mac' => 'B8-83-03-00-00-02', 'model' => 'Unknown'],
                ['type' => 'ap', 'name' => 'EAP', 'mac' => '20-23-51-00-00-03', 'clientCount' => 1, 'wiredUpLink' => ['upLinkPort' => ['port' => 4], 'linkSpeed' => 3], 'channel2g' => 6, 'channel5g' => 100],
                ['type' => 'ap', 'name' => 'Mesh', 'mac' => '20-23-51-00-00-04', 'wirelessUpLink' => ['uplinkMac' => '20-23-51-00-00-03']]
            ],
            'topologyEdges' => [
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => 'B8-83-03-00-00-02'],
                ['upLinkMac' => 'A8-29-48-00-00-01', 'downLinkMac' => '20-23-51-00-00-03'],
                ['upLinkMac' => '20-23-51-00-00-03', 'downLinkMac' => '20-23-51-00-00-04'],
                ['upLinkMac' => 'FF-FF-FF-FF-FF-FF', 'downLinkMac' => '20-23-51-00-00-03']
            ]
        ], SiteData::DeviceStatus([['mac' => 'a8-29-48-00-00-01', 'status' => 1], ['mac' => '20-23-51-00-00-03', 'status' => 0]]));
        $this->assertCount(4, $Topology['nodes']);
        $this->assertSame('', $Topology['nodes'][1]['model']);
        $this->assertNull($Topology['nodes'][1]['status']);
        $this->assertSame(1, $Topology['nodes'][0]['status']);
        $this->assertSame(['port' => 4, 'speed' => 1000, 'channels' => [6, 100]], array_intersect_key($Topology['nodes'][2], array_flip(['port', 'speed', 'channels'])));
        // Kante zu unbekanntem Gerät entfällt, Mesh-Verbindung markiert
        $this->assertSame([
            ['A8-29-48-00-00-01', 'B8-83-03-00-00-02', false],
            ['A8-29-48-00-00-01', '20-23-51-00-00-03', false],
            ['20-23-51-00-00-03', '20-23-51-00-00-04', true]
        ], $Topology['edges']);
    }

    public function testPresentationParametersAreValid(): void
    {
        foreach (Variables::Definitions as $Ident => $Definition) {
            PresentationSchema::Check($this, (string) $Ident, $Definition[Definition::Type], $Definition[Definition::Presentation]);
        }
    }

    public function testEveryCaptionIsTranslated(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../Omada Site/locale.json'), true)['translations']['de'];
        foreach (Variables::Definitions as $Definition) {
            $this->assertArrayHasKey($Definition[Definition::Name], $Locale, $Definition[Definition::Name]);
            foreach ($Definition[Definition::Presentation]['INTERVALS'] ?? [] as $Entry) {
                if (($Entry['ConstantActive'] ?? true) && isset($Entry['ConstantValue'])) {
                    $this->assertArrayHasKey($Entry['ConstantValue'], $Locale);
                }
            }
        }
    }
    public function testTemplatesMatchDocumentation(): void
    {
        $Value = \Omada\Presentation::ValuePresentation;
        PresentationSchema::Check($this, 'Interval', VARIABLETYPE_INTEGER, ['PRESENTATION' => $Value, 'INTERVALS' => [\Omada\Presentation::Interval]]);
        // Optionen ohne `Value` (Typ je Variable): erst mit dem Wert des Eintrags vollständig, für jeden Variablentyp.
        $this->assertArrayNotHasKey('Value', \Omada\Presentation::Option);
        $this->assertArrayNotHasKey('Value', \Omada\Presentation::EnumerationOption);
        PresentationSchema::Check($this, 'Option', VARIABLETYPE_BOOLEAN, ['PRESENTATION' => $Value, 'OPTIONS' => [[...\Omada\Presentation::Option, 'Value' => true]]]);
        PresentationSchema::Check($this, 'Option', VARIABLETYPE_STRING, ['PRESENTATION' => $Value, 'OPTIONS' => [[...\Omada\Presentation::Option, 'Value' => 'a']]]);
        foreach ([VARIABLETYPE_BOOLEAN => true, VARIABLETYPE_INTEGER => 1, VARIABLETYPE_FLOAT => 1.5, VARIABLETYPE_STRING => 'a'] as $Type => $Option) {
            PresentationSchema::Check($this, 'EnumerationOption', $Type, ['PRESENTATION' => \Omada\Presentation::Enumeration, 'OPTIONS' => [[...\Omada\Presentation::EnumerationOption, 'Value' => $Option]]]);
        }
    }

    public function testTranslatedPresentationTextsExist(): void
    {
        $Known = PresentationSchema::Known()[\Omada\Presentation::ValuePresentation];
        foreach (\Omada\PresentationTexts::Parameters as $Parameter) {
            $this->assertArrayHasKey($Parameter, $Known['common'], $Parameter);
        }
        foreach (\Omada\PresentationTexts::ListFields as $List => $Fields) {
            $Type = ($List === 'OPTIONS') ? VARIABLETYPE_BOOLEAN : VARIABLETYPE_INTEGER;
            $this->assertSame([], array_diff($Fields, array_keys(PresentationSchema::ListFields(\Omada\Presentation::ValuePresentation, $Type, $List))), $List);
        }
    }

    /**
     * Die Darstellung an den Kernel darf keine PHP-Referenzen enthalten: Die C++-Edition (9.1) meldet sonst
     * `Cannot auto-convert value for parameter PresentationOptional (Type is not supported)` (paresy, Forum 145293).
     * Die Stubs lösen Referenzen auf, deshalb hier über debug_zval_dump prüfen.
     */
    public function testTranslatedPresentationHasNoReferences(): void
    {
        $Writer = new class() {
            use \Omada\VariableWriter;

            public function Translate(string $Text): string
            {
                return $Text;
            }

            public function Run(array $Presentation): array
            {
                return $this->TranslatePresentation($Presentation);
            }

            protected function VariableDefinitions(): array
            {
                return [];
            }
        };
        foreach (Variables::Definitions as $Ident => $Definition) {
            $Presentation = $Writer->Run($Definition[Definition::Presentation]);
            ob_start();
            debug_zval_dump($Presentation);
            $Dump = (string) ob_get_clean();
            $this->assertStringNotContainsString('reference', $Dump, (string) $Ident);
            foreach (['OPTIONS', 'INTERVALS'] as $List) {
                if (isset($Presentation[$List])) {
                    $this->assertIsString($Presentation[$List], $Ident . ' ' . $List);
                }
            }
        }
    }
}
