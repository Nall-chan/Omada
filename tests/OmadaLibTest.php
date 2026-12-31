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
    public function testActions(): void
    {
        // Öffentliche Methoden aller Module und der gemeinsamen Basis
        $Code = '';
        foreach (array_merge(glob(__DIR__ . '/../Omada */module.php'), [__DIR__ . '/../libs/OmadaDevice.php']) as $File) {
            $Code .= file_get_contents($File);
        }
        $Ids = [];
        foreach (glob(__DIR__ . '/../actions/*.json') as $File) {
            $Action = json_decode(file_get_contents($File), true);
            $Name = basename($File);
            $this->assertIsArray($Action, $Name);
            $this->assertMatchesRegularExpression('/^\{[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}\}$/', $Action['id'], $Name);
            $Ids[] = $Action['id'];
            $this->assertArrayHasKey($Action['caption'], $Action['locale']['de'], $Name . ': caption not translated');
            // Auch im Dialog „Instanzfunktionen ausführen“ anbieten
            $this->assertContains('TestCommands', $Action['restrictions']['includeEnvironments'] ?? [], $Name);
            $Script = implode("\n", (array) $Action['action']);
            preg_match_all('/OMADA_(\w+)\(/', $Script, $Matches);
            $this->assertNotEmpty($Matches[1], $Name);
            foreach ($Matches[1] as $Function) {
                $this->assertMatchesRegularExpression('/public function ' . $Function . '\(/', $Code, $Name . ': OMADA_' . $Function . ' missing');
            }
        }
        $this->assertGreaterThan(0, count($Ids));
        $this->assertSame(count($Ids), count(array_unique($Ids)));
    }

    public function testDiscovery(): void
    {
        $Key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $Public = openssl_pkey_get_details($Key)['key'];
        // Anfrage: 4 Byte Länge + JSON wie die Omada-App
        $Request = Omada\Discovery\Discovery::Request($Public);
        $Json = substr($Request, 4);
        $this->assertSame(strlen($Json), unpack('N', substr($Request, 0, 4))[1]);
        $Data = json_decode($Json, true);
        $this->assertSame(2, $Data['request_type']);
        $this->assertSame($Public, $Data['params'][0]['key']);
        // Antwort wie vom Controller: RSA-OAEP(AES-Schlüssel + IV), AES-128-CBC(JSON)
        $Secret = random_bytes(32);
        $Payload = json_encode(['id' => 'abc123', 'ip' => '192.168.1.2', 'httpsPort' => 8043, 'name' => 'Omada Controller', 'version' => '6.4.0.33']);
        openssl_public_encrypt($Secret, $EncryptedKey, $Public, OPENSSL_PKCS1_OAEP_PADDING);
        $Load = openssl_encrypt($Payload, 'aes-128-cbc', substr($Secret, 0, 16), OPENSSL_RAW_DATA, substr($Secret, 16, 16));
        $Answer = json_encode(['version' => 1, 'key' => base64_encode($EncryptedKey), 'load' => base64_encode($Load)]);
        $Controller = Omada\Discovery\Discovery::ParseResponse(pack('N', strlen($Answer)) . $Answer, $Key);
        $this->assertSame('abc123', $Controller['id']);
        $this->assertSame('https://192.168.1.2:8043', Omada\Discovery\Discovery::HostUrl($Controller));
        // Open API erst ab Controller 5.12; unbekannte Version sperrt nicht
        $this->assertTrue(Omada\Discovery\Discovery::SupportsOpenApi('6.4.0.33'));
        $this->assertTrue(Omada\Discovery\Discovery::SupportsOpenApi('5.12.9'));
        $this->assertFalse(Omada\Discovery\Discovery::SupportsOpenApi('5.9.31'));
        $this->assertFalse(Omada\Discovery\Discovery::SupportsOpenApi('1.2.3 Build 20200430'));
        $this->assertTrue(Omada\Discovery\Discovery::SupportsOpenApi(''));
        // Ungültige Antworten
        $this->assertNull(Omada\Discovery\Discovery::ParseResponse('', $Key));
        $this->assertNull(Omada\Discovery\Discovery::ParseResponse(pack('N', 2) . '{}', $Key));
        // Broadcast-Adressen je Schnittstelle
        $this->assertSame(['255.255.255.255', '192.168.201.255', '10.0.255.255'], Omada\Discovery\Discovery::BroadcastAddresses([
            'eth0' => ['unicast' => [['address' => '192.168.201.10', 'netmask' => '255.255.255.0'], ['address' => 'fe80::1', 'netmask' => 'ffff::']]],
            'eth1' => ['unicast' => [['address' => '10.0.0.5', 'netmask' => '255.255.0.0']]],
            'lo'   => ['unicast' => [['address' => '127.0.0.1', 'netmask' => '255.0.0.0']]]
        ]));
    }

    public function testAnonymize(): void
    {
        $Data = [
            'mac'      => 'A8-29-48-96-C3-1D',
            'uplink'   => ['mac' => 'a8:29:48:96:c3:1d', 'text' => 'client 98-E0-D9-00-00-01 on [ap:A8-29-48-96-C3-1D]'],
            'ip'       => '192.168.201.4',
            'publicIp' => '8.8.4.4',
            'ipv6'     => '2a02:810d:1234::1',
            'ipv6ll'   => 'fe80::ae15:a2ff:fe87:7a16',
            'ipv6ula'  => 'fd12:3456:789a::ae15:a2ff:fe87:7a16',
            'ipv6priv' => 'fe80::1',
            'sn'       => 'Y21C123456789',
            'psk'      => 'geheim',
            'version'  => '1.0.5 Build 20260325',
            'speed'    => 1000
        ];
        $Map = [];
        $Result = Omada\Api\Protocol::Anonymize($Data, $Map);
        // MAC einheitlich ersetzt, auch in anderer Schreibweise und im Text
        $this->assertMatchesRegularExpression('/^02-00-00-00-00-[0-9A-F]{2}$/', $Result['mac']);
        $this->assertSame($Result['mac'], $Result['uplink']['mac']);
        $this->assertStringContainsString('[ap:' . $Result['mac'] . ']', $Result['uplink']['text']);
        $this->assertStringNotContainsString('98-E0-D9', $Result['uplink']['text']);
        // LAN-Adresse bleibt, öffentliche Adressen werden ersetzt
        $this->assertSame('192.168.201.4', $Result['ip']);
        $this->assertStringStartsWith('203.0.113.', $Result['publicIp']);
        $this->assertStringStartsWith('2001:db8::', $Result['ipv6']);
        // EUI-64 (aus der MAC gebildet) wird ersetzt, sonstige link-local-Adressen bleiben
        $this->assertStringStartsWith('fe80::', $Result['ipv6ll']);
        $this->assertStringNotContainsString('fe87', $Result['ipv6ll']);
        $this->assertStringStartsWith('fd00::', $Result['ipv6ula']);
        $this->assertSame('fe80::1', $Result['ipv6priv']);
        $this->assertSame('***', $Result['sn']);
        $this->assertSame('***', $Result['psk']);
        $this->assertSame('1.0.5 Build 20260325', $Result['version']);
        $this->assertSame(1000, $Result['speed']);
        $this->assertStringNotContainsString('A8-29-48', json_encode($Result));
    }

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

        // Kabelgebundener Client (Text aus dem Zustellprotokoll des Controllers)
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

    public function testEventText(): void
    {
        // Live-Mitschnitt 2026-12-20, Controller 6.4.0.33
        $this->assertSame('Site Remote Logging configured successfully.', Protocol::EventText('{"details":{},"operation":"Site Remote Logging configured successfully."}'));
        $Client = '[client:98-E0-81-1F-1E-6E] (IP: 192.168.201.175) went online on [ap:98-BA-5F-C3-F3-8A] with SSID "DragonHouse" on channel 1.';
        $this->assertSame($Client, Protocol::EventText($Client));
        // JSON ohne operation bleibt unverändert
        $this->assertSame('{"details":{}}', Protocol::EventText('{"details":{}}'));
        $this->assertSame('{kein json', Protocol::EventText('{kein json'));
    }

    public function testDisabledClientEvents(): void
    {
        $Events = [
            ['key' => 'LOGIN_OK', 'shortMsg' => 'User Logged In', 'enable' => false, 'email' => false, 'webhook' => false],
            ['key' => 'AP_C_OK', 'shortMsg' => 'Wireless Client Connected', 'enable' => true, 'email' => false, 'webhook' => false],
            ['key' => 'W_C_DISCONN', 'shortMsg' => 'Wireless Client Disconnected', 'enable' => false, 'email' => false, 'webhook' => false],
            ['key' => 'L_C_CONN', 'shortMsg' => '', 'enable' => false],
            ['key' => 'L_C_DISCONN', 'shortMsg' => 'Wired Client Disconnected', 'enable' => true]
        ];
        // Fremde Keys zählen nicht, fehlender Kurztext → Key
        $this->assertSame(['Wireless Client Disconnected', 'L_C_CONN'], Omada\IO\Syslog::DisabledClientEvents($Events));
        $this->assertSame([], Omada\IO\Syslog::DisabledClientEvents([]));
    }

    public function testSyslogTargetState(): void
    {
        $Syslog = Omada\IO\Syslog::class;
        $This = ['enable' => true, 'host' => '192.168.1.10', 'port' => 5514, 'moreClientLog' => false];
        $this->assertSame($Syslog::TargetThis, $Syslog::TargetState($This, '192.168.1.10', 5514));
        $this->assertSame('192.168.1.10:5514', $Syslog::TargetText($This));
        // Anderes Symcon-System oder anderer Port
        $this->assertSame($Syslog::TargetOther, $Syslog::TargetState($This, '192.168.1.20', 5514));
        $this->assertSame($Syslog::TargetOther, $Syslog::TargetState($This, '192.168.1.10', 514));
        // Ohne eigenen UDP Socket (Port 0) nie „diese Instanz“
        $this->assertSame($Syslog::TargetOther, $Syslog::TargetState($This, '192.168.1.10', 0));
        // Abgeschaltet oder leer
        $Off = ['enable' => false, 'host' => '192.168.1.10', 'port' => 5514];
        $this->assertSame($Syslog::TargetOff, $Syslog::TargetState($Off, '192.168.1.10', 5514));
        $this->assertSame('', $Syslog::TargetText($Off));
        $this->assertSame($Syslog::TargetOff, $Syslog::TargetState([], '192.168.1.10', 5514));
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

    public function testColorSchemeOnlyOnInputs(): void
    {
        // color-scheme an html/:root lässt das iframe im dunklen Design deckend dunkel zeichnen (Regel Kachel-HTML-SDK).
        foreach (glob(__DIR__ . '/../libs/tile/*.js') as $File) {
            $this->assertStringNotContainsString('colorScheme', file_get_contents($File), $File);
        }
        foreach (glob(__DIR__ . '/../libs/tile/*.css') as $File) {
            preg_match_all('/([^{}]*)\{[^}]*color-scheme/', file_get_contents($File), $Matches);
            foreach ($Matches[1] as $Selector) {
                foreach (array_map('trim', explode(',', $Selector)) as $Part) {
                    $this->assertMatchesRegularExpression('/^(input|select|textarea)\b/', $Part, $File);
                }
            }
        }
    }

    public function testReplicationStandby(): void
    {
        // Im StandBy einer Replikation verbindet sich die IO nicht (Status 106). Die Replikationsfunktionen fehlen in den Stubs.
        $Code = file_get_contents(__DIR__ . '/../Omada IO/module.php');
        $this->assertStringContainsString("function_exists('IPS_IsReplicationActive')", $Code);
        $this->assertStringNotContainsString('IS_STANDBY', $Code, 'Kernel-Konstante nicht in jeder Version vorhanden');
        // StandBy erst nach der Prüfung auf "Open" (geschlossen bleibt 104) und vor dem Verbinden.
        $Apply = substr($Code, strpos($Code, 'public function ApplyChanges'), 2500);
        $Open = strpos($Apply, 'Property::Open');
        $Standby = strpos($Apply, 'IsReplicationStandby()');
        $Connect = strpos($Apply, '$this->Connect(');
        $this->assertTrue(($Open < $Standby) && ($Standby < $Connect), 'Order in ApplyChanges');
        // Status 106 im Formular, Meldungen übersetzt.
        $Codes = array_column(json_decode(file_get_contents(__DIR__ . '/../Omada IO/form.json'), true)['status'], 'code');
        $this->assertContains(106, $Codes);
        $Locale = json_decode(file_get_contents(__DIR__ . '/../Omada IO/locale.json'), true)['translations']['de'];
        foreach (['Standby (replication)', 'The instance is in standby of a replication.', 'Syslog could not be moved to this system: %s', 'Syslog of %d site(s) moved from %s to %s (promoted to replication master).'] as $Text) {
            $this->assertArrayHasKey($Text, $Locale, $Text);
        }
    }

    public function testPrefixDoesNotCollideWithPhpFunctions(): void
    {
        // Symcon legt OMADA_<Methode> global an; PHP-Funktionsnamen ignorieren die Groß-/Kleinschreibung.
        foreach (get_defined_functions()['internal'] as $Function) {
            $this->assertStringStartsNotWith('omada_', $Function);
        }
    }
    public function testNoSuppressedOwnCalls(): void
    {
        // Objekt-IDs nur über FindIDForIdent (Trait FindIdent), kein @ vor eigenen Funktionen.
        $Files = array_merge(glob(__DIR__ . '/../libs/*.php'), glob(__DIR__ . '/../Omada */module.php'));
        foreach ($Files as $File) {
            $Lines = preg_grep('/@\$this->/', file($File));
            foreach ($Lines as $Line) {
                $this->assertStringContainsString('return (int) @$this->GetIDForIdent($Ident);', $Line, basename(dirname($File)) . '/' . basename($File));
            }
        }
    }
}
