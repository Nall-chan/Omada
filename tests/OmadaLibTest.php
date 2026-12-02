<?php

declare(strict_types=1);

use Omada\Api\ApiException;
use Omada\Api\AuthException;
use Omada\Api\Protocol;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../libs/OmadaLib.php';

/**
 * Tests der Protokollteile ohne Symcon-Abhängigkeit.
 * Antworten entsprechen Live-Mitschnitten eines Controllers 6.4.0.33 (gekürzt).
 */
class OmadaLibTest extends TestCase
{
    public function testEffectiveStatusUsesDetailStatus(): void
    {
        // Live: EAP-Neustart meldet status 1 mit detailStatus 13.
        $this->assertSame(5, Protocol::EffectiveStatus(1, 13));
        $this->assertSame(6, Protocol::EffectiveStatus(1, 12));
        $this->assertSame(1, Protocol::EffectiveStatus(1, 14));
        $this->assertSame(1, Protocol::EffectiveStatus(1, 15));
        $this->assertSame(0, Protocol::EffectiveStatus(0, 0));
        $this->assertSame(3, Protocol::EffectiveStatus(1, 31));
        $this->assertSame(4, Protocol::EffectiveStatus(4, 40));
        $this->assertSame(7, Protocol::EffectiveStatus(1, 11));
        // Unbekannter oder fehlender Detailstatus: status gilt.
        $this->assertSame(1, Protocol::EffectiveStatus(1, 999));
        $this->assertSame(0, Protocol::EffectiveStatus(0, null));
        $this->assertNull(Protocol::EffectiveStatus(null, null));
        foreach ([0, 1, 2, 3, 4, 5, 6, 7] as $Value) {
            $this->assertArrayHasKey($Value, Protocol::DeviceStatus);
        }
    }

    public function testParseResponseReturnsResult(): void
    {
        $Body = '{"errorCode":0,"msg":"Success.","result":{"totalRows":1,"data":[{"siteId":"abc"}]}}';
        $this->assertSame(['totalRows' => 1, 'data' => [['siteId' => 'abc']]], Protocol::ParseResponse($Body));
    }

    public function testParseResponseKnownApiError(): void
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionCode(-39742);
        $this->expectExceptionMessage('The Agile Series Switch should use the corresponding path.');
        Protocol::ParseResponse('{"errorCode":-39742,"msg":"The Agile Series Switch should use the corresponding path."}');
    }

    public function testParseResponseUnknownErrorUsesControllerMessage(): void
    {
        try {
            Protocol::ParseResponse('{"errorCode":-99999,"msg":"Something new."}');
            $this->fail('No exception');
        } catch (ApiException $e) {
            $this->assertNotInstanceOf(AuthException::class, $e);
            $this->assertSame('Something new.', $e->getMessage());
            $this->assertSame(-99999, $e->getCode());
        }
    }

    public function testParseResponseAuthErrors(): void
    {
        foreach ([-44106, -44112, -44113, -44114, -44211, -44212] as $Code) {
            try {
                Protocol::ParseResponse('{"errorCode":' . $Code . ',"msg":"x"}');
                $this->fail('No exception for ' . $Code);
            } catch (AuthException $e) {
                $this->assertSame($Code, $e->getCode());
            }
        }
    }

    public function testParseResponseInvalidJson(): void
    {
        $this->expectException(ApiException::class);
        Protocol::ParseResponse('<html>Login</html>');
    }

    public function testMaskSensitiveRecursive(): void
    {
        $Data = [
            'accessToken'  => 'AT-1234567890',
            'refreshToken' => 'RT-abc',
            'expiresIn'    => 7200,
            'list'         => [['name' => 'Symcon', 'shardedSecret' => 'geheim']],
            'client_secret'=> 'xyz'
        ];
        $Masked = Protocol::MaskSensitive($Data);
        $this->assertSame('***(13)', $Masked['accessToken']);
        $this->assertSame('***(6)', $Masked['refreshToken']);
        $this->assertSame(7200, $Masked['expiresIn']);
        $this->assertSame('Symcon', $Masked['list'][0]['name']);
        $this->assertSame('***(6)', $Masked['list'][0]['shardedSecret']);
        $this->assertSame('***(3)', $Masked['client_secret']);
        $this->assertStringNotContainsString('AT-1234567890', json_encode($Masked));
    }

    public function testEnableWebhookNotificationsChangesOnlySelectedKeys(): void
    {
        // Auszug aus GET site/log-notification (Live-Mitschnitt)
        $Current = [
            ['key' => 'DEV_CONN', 'shortMsg' => 'Device Connected', 'enable' => true, 'email' => false, 'webhook' => false],
            ['key' => 'DEV_DISCONN', 'shortMsg' => 'Device Disconnected', 'enable' => true, 'email' => true, 'webhook' => false],
            ['key' => 'AP_C_OK', 'shortMsg' => 'Client Online (Wireless)', 'enable' => false, 'email' => false, 'webhook' => false],
            ['key' => 'OSG_DHCP_LEASE_POOL_EXHAUSTED', 'enable' => true, 'email' => true, 'webhook' => true],
            ['key' => 'L_C_CONN', 'enable' => true, 'email' => false, 'webhook' => true]
        ];
        $Changed = Omada\Api\Protocol::EnableWebhookNotifications($Current, ['DEV_CONN', 'DEV_DISCONN', 'AP_C_OK', 'L_C_CONN', 'UNKNOWN']);
        // Vollständige Liste, shortMsg entfernt, nicht ausgewählte Einträge unverändert.
        $this->assertSame([
            ['key' => 'DEV_CONN', 'enable' => true, 'email' => false, 'webhook' => true],
            ['key' => 'DEV_DISCONN', 'enable' => true, 'email' => true, 'webhook' => true],
            ['key' => 'AP_C_OK', 'enable' => true, 'email' => false, 'webhook' => true],
            ['key' => 'OSG_DHCP_LEASE_POOL_EXHAUSTED', 'enable' => true, 'email' => true, 'webhook' => true],
            ['key' => 'L_C_CONN', 'enable' => true, 'email' => false, 'webhook' => true]
        ], $Changed);
    }

    public function testParseSyslogControllerClientEvents(): void
    {
        // Live-Mitschnitte Controller 6.4.0.33 (MAC/IP gekürzt verändert)
        $Online = Omada\Api\Protocol::ParseSyslog('<142>1 2026-12-01 16:51:33 Omada Controller-DragonHouse - - - [client:98-E0-81-1F-1E-6E] (IP: 192.168.201.175) went online on [ap:98-BA-5F-C3-F3-8A] with SSID "DragonHouse" on channel 1.');
        $this->assertSame(142, $Online['Priority']);
        $this->assertSame('Omada Controller-DragonHouse', $Online['Host']);
        $this->assertSame(
            ['Client' => '98-E0-81-1F-1E-6E', 'Online' => true, 'Device' => '98-BA-5F-C3-F3-8A'],
            Omada\Api\Protocol::ParseClientEvent($Online['Message'])
        );

        $Offline = Omada\Api\Protocol::ParseSyslog("<142>1 2026-12-01 16:53:34 Omada Controller-DragonHouse - - - [client:BA-B1-26-53-EF-72] (IP: 192.168.201.65) went offline from SSID \"DragonHouse\" on [ap:98-BA-5F-C3-F3-8A] (1h21m connected, 4.09MB).\r\n");
        $this->assertSame(
            ['Client' => 'BA-B1-26-53-EF-72', 'Online' => false, 'Device' => '98-BA-5F-C3-F3-8A'],
            Omada\Api\Protocol::ParseClientEvent($Offline['Message'])
        );

        // Kabelgebundener Client (Text aus dem Webhook-Zustellprotokoll)
        $this->assertSame(
            ['Client' => 'EA-50-69-20-20-81', 'Online' => false, 'Device' => 'A8-29-48-96-C3-1D'],
            Omada\Api\Protocol::ParseClientEvent('[client:EA-50-69-20-20-81] went offline from network "Default" on [switch:A8-29-48-96-C3-1D](connected time:29h0m connected, traffic: 0Bytes).')
        );
    }

    public function testParseSyslogOperationAndDeviceLines(): void
    {
        $Operation = Omada\Api\Protocol::ParseSyslog('<158>1 2026-12-01 16:51:15 Omada Controller-DragonHouse - - - {"details":{},"operation":"Site Remote Logging configured successfully."}');
        $this->assertSame('{"details":{},"operation":"Site Remote Logging configured successfully."}', $Operation['Message']);
        $this->assertNull(Omada\Api\Protocol::ParseClientEvent($Operation['Message']));

        $Device = Omada\Api\Protocol::ParseSyslog("<6>Dec  1 16:51:15 192.168.201.163 [1796140275.400000078] AP MAC=98:ba:5f:c3:f3:8a MAC SRC=94:7b:ae:c5:66:46\r\n\0");
        $this->assertSame(6, $Device['Priority']);
        $this->assertSame('192.168.201.163', $Device['Host']);

        $this->assertNull(Omada\Api\Protocol::ParseSyslog('kein syslog'));
    }

    public function testSiteIdFromSyslogHost(): void
    {
        $Map = ['DragonHouse' => 'site1', 'House' => 'site2'];
        $this->assertSame('site1', Omada\Api\Protocol::SiteIdFromSyslogHost('Omada Controller-DragonHouse', $Map));
        $this->assertSame('site2', Omada\Api\Protocol::SiteIdFromSyslogHost('Omada Controller-House', $Map));
        $this->assertSame('', Omada\Api\Protocol::SiteIdFromSyslogHost('Omada Controller-Other', $Map));
    }

    public function testBuildUrls(): void
    {
        $this->assertSame(
            'https://192.168.1.10:8043/openapi/v1/abc123/sites/s1/devices?page=1',
            Protocol::BuildApiUrl('https://192.168.1.10:8043/ ', 'abc123', '/sites/s1/devices?page=1')
        );
        $this->assertSame(
            'https://host:8043/openapi/authorize/token?grant_type=client_credentials',
            Protocol::BuildTokenUrl('https://host:8043/', ['grant_type' => 'client_credentials'])
        );
    }

    public function testEveryErrorCodeIsTranslated(): void
    {
        $Locale = json_decode(file_get_contents(__DIR__ . '/../Omada IO/locale.json'), true)['translations']['de'];
        foreach (Protocol::ErrorCodes as $Code => $Text) {
            $this->assertArrayHasKey($Text, $Locale, 'Missing translation for ' . $Code);
        }
    }

    public function testModuleCodeUsesNoUnknownApiConstants(): void
    {
        // Reste des alten Protokolls dürfen nicht mehr vorkommen.
        foreach (glob(__DIR__ . '/../Omada */module.php') as $File) {
            $Code = file_get_contents($File);
            $this->assertStringNotContainsString('unserialize(', $Code, $File);
            $this->assertStringNotContainsString("'URI'", $Code, $File);
            $this->assertStringNotContainsString('trigger_error', $Code, $File);
        }
    }

    public function testPrefixDoesNotCollideWithPhpFunctions(): void
    {
        // Symcon legt OMADA_<Methode> global an; PHP-Funktionsnamen ignorieren die Groß-/Kleinschreibung.
        foreach (get_defined_functions()['internal'] as $Function) {
            $this->assertStringStartsNotWith('omada_', $Function);
        }
    }
}
