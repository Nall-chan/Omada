<?php

declare(strict_types=1);

/**
 * OmadaLib
 * Konstanten und Protokoll-Hilfsfunktionen für die Open API des Omada Controllers.
 * Enthält keine Abhängigkeiten zu Symcon, damit die Protokollteile per Unit-Test prüfbar sind.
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
     * HTTP-Methoden der Open API.
     */
    class HTTP
    {
        public const GET = 'GET';
        public const POST = 'POST';
        public const PUT = 'PUT';
        public const PATCH = 'PATCH';
        public const DELETE = 'DELETE';

        public const All = [self::GET, self::POST, self::PUT, self::PATCH, self::DELETE];
    }

    /**
     * GUIDs der Module und Datenfluss-Schnittstellen.
     */
    class GUID
    {
        public const IO = '{8A16DB7A-4364-BD9F-6655-C9D50E243F30}';
        public const Configurator = '{5C9AA2D9-28F0-D21E-C9DF-E3FCF7F07A6E}';
        public const DeviceAP = '{B2DEEBE5-6C9A-0670-D140-FCE85057B1C2}';
        public const DeviceSwitch = '{DCC8CDD7-7DB3-4901-A220-887CD79A33C4}';
        public const DeviceSwitchEs = '{2E8E4A0D-8A60-4D85-8C92-1F34A611BFEC}';
        public const DeviceGateway = '{E0E191D9-4950-4579-AFA9-2F650830A7A4}';
        public const DeviceClients = '{22C955CC-6574-4837-9689-875E2DC0DB8E}';
        public const DeviceSite = '{4A7755CB-D758-0FBB-D8BE-98842C9F03F8}';
        public const SendToChild = '{1454367C-E0FB-EB0C-40C3-58E56BE65449}';
        public const SendToIO = '{493E30A2-019A-B3BA-2642-083F773B8E56}';
        public const UdpSocket = '{82347F20-F541-41E1-AC5B-A636FD3AE2D8}';
        public const UdpRx = '{9082C662-7864-D5CA-863F-53999200D897}';
        public const UdpTx = '{8E4D9B23-E0F2-1E05-41D8-C21EA53B8706}';
    }

    /**
     * Felder der Datenpakete zwischen IO und Kind-Instanzen.
     *
     * Kind → IO (ForwardData): DataID, Method, Path, ApiVersion, Body
     * IO → Kind (Antwort):     Result oder Error
     * IO → Kind (Polling):     DataID, SiteId, Type, Data
     */
    class Flow
    {
        public const DataID = 'DataID';
        public const Method = 'Method';
        public const Path = 'Path';
        public const ApiVersion = 'ApiVersion';
        public const Body = 'Body';
        public const Result = 'Result';
        public const Error = 'Error';

        /** Fehlercode der Open API zum Fehler (nur bei Fehlern des Controllers, sonst fehlt das Feld). */
        public const Code = 'Code';
        public const SiteId = 'SiteId';
        public const Type = 'Type';
        public const Data = 'Data';

        // Werte für Type
        public const TypeSites = 'Sites';
        public const TypeDevices = 'Devices';
        public const TypeClients = 'Clients';
        public const TypeEvent = 'Event';
    }

    /**
     * Objekt-ID zu einem Ident ohne Warnung (die SDK-Funktion fehlt in Symcon noch).
     */
    trait FindIdent
    {
        /**
         * @return int ID des Objekts, 0 wenn es nicht existiert
         */
        protected function FindIDForIdent(string $Ident): int
        {
            return (int) @$this->GetIDForIdent($Ident);
        }
    }

    /**
     * Gemeinsame Anfrage-Funktion für alle Instanzen unterhalb der Omada IO.
     *
     * Fehler meldet die Funktion per echo an den Aufrufer und gibt false zurück.
     */
    trait RequestToIO
    {
        /**
         * Sendet eine Anfrage über die IO an den Controller.
         *
         * @param string     $Method     HTTP-Methode (siehe \Omada\HTTP)
         * @param string     $Path       Pfad relativ zu /openapi/v1/{omadacId}/ inkl. Query
         * @param array|null $Body       JSON-Body oder null
         * @param string     $ApiVersion Header api-version (z.B. 'v2'), leer = ohne
         *
         * @return mixed Feld 'result' der Antwort, false bei Fehler
         */
        protected function RequestToIO(string $Method, string $Path, ?array $Body = null, string $ApiVersion = ''): mixed
        {
            $Data = $this->RequestToIOSilent($Method, $Path, $Body, $ApiVersion);
            if (array_key_exists(Flow::Error, $Data)) {
                echo $Data[Flow::Error] . PHP_EOL;
                return false;
            }
            return $Data[Flow::Result];
        }

        /**
         * Wie RequestToIO, gibt aber nichts aus (z.B. für GetConfigurationForm).
         *
         * @return array ['Result' => mixed] oder ['Error' => string]
         */
        protected function RequestToIOSilent(string $Method, string $Path, ?array $Body = null, string $ApiVersion = ''): array
        {
            if (!$this->HasActiveParent()) {
                return [Flow::Error => $this->Translate('Instance has no active parent.')];
            }
            $Response = $this->SendDataToParent(json_encode([
                Flow::DataID     => GUID::SendToIO,
                Flow::Method     => $Method,
                Flow::Path       => $Path,
                Flow::ApiVersion => $ApiVersion,
                Flow::Body       => $Body
            ]));
            $Data = json_decode($Response, true);
            if (!is_array($Data) || (!array_key_exists(Flow::Error, $Data) && !array_key_exists(Flow::Result, $Data))) {
                return [Flow::Error => $this->Translate('Invalid answer from IO.')];
            }
            return $Data;
        }
    }
}

namespace Omada\Api
{
    /**
     * Ausnahme für Fehler der Open API (errorCode != 0).
     */
    class ApiException extends \Exception
    {
    }

    /**
     * Ausnahme für Anmeldefehler (ungültige Zugangsdaten, Token, API Key, HTTP 401/403).
     */
    class AuthException extends ApiException
    {
    }

    /**
     * Ausnahme für Verbindungsfehler (Controller nicht erreichbar, Timeout, HTTP 5xx).
     */
    class ConnectionException extends \Exception
    {
    }

    /**
     * Konstanten und Hilfsfunktionen des Protokolls.
     */
    class Protocol
    {
        public const ErrorCode = 'errorCode';
        public const Message = 'msg';
        public const Result = 'result';

        public const BasePath = '/openapi/';
        public const TokenPath = 'authorize/token';
        public const InfoPath = '/api/info';

        /**
         * linkSpeed der Open API in Mbit/s (Doku getDeviceList/topology; 5 = 10 Gbit/s am ER8411 bestätigt).
         * Die Doku von switches/ports/overview nennt abweichend 4 = 10 Gbit/s. Das ist falsch: Der TL-SG3210XHP-M2 meldet 4 an seinen
         * 2,5G-Ports und 5 an den SFP+-Ports (Testdaten 2026-12-14).
         */
        public const LinkSpeeds = [1 => 10, 2 => 100, 3 => 1000, 4 => 2500, 5 => 10000, 6 => 5000, 7 => 25000, 8 => 100000];

        // Fehlercodes mit besonderer Behandlung
        public const AccessTokenExpired = -44112;
        public const AccessTokenInvalid = -44113;
        public const RefreshTokenExpired = -44114;

        /** Pfad oder api-version kennt der Controller nicht (ältere Controller-Versionen). */
        public const UnsupportedPath = -1600;

        /**
         * Fehlercodes laut Access Guide 6.4.0 (Englisch, Übersetzung per locale.json).
         *
         * @var array<int,string>
         */
        public const ErrorCodes = [
            -1001  => 'Invalid parameter.',
            -1005  => 'Operation forbidden.',
            -1007  => 'The access has no permission for this function. Check the role of the Open API credential.',
            -1600  => 'Unsupported request path or API version.',
            -33004 => 'The site is busy, please try again later.',
            -39020 => 'No device is ready for the update.',
            -39026 => 'The firmware is already up to date.',
            -39050 => 'This device does not exist.',
            -39501 => 'This gateway does not exist.',
            -39700 => 'The switch does not exist.',
            -39701 => 'Port does not exist.',
            -39737 => 'The port profile override must be enabled first.',
            -39747 => 'This switch does not support PoE.',
            -39742 => 'The Agile Series Switch should use the corresponding path.',
            -41025 => 'This action is only available for wireless clients.',
            -44106 => 'The client id or client secret is invalid.',
            -44107 => 'The response type is invalid.',
            -44108 => 'The CSRF token is invalid.',
            -44109 => 'The session id is invalid.',
            -44110 => 'The auth code has expired.',
            -44111 => 'The grant type is invalid.',
            -44112 => 'The access token has expired.',
            -44113 => 'The access token is invalid.',
            -44114 => 'The refresh token has expired.',
            -44116 => 'Open API authorization failed, please check the parameters.',
            -44118 => 'This interface only supports the authorization code mode.',
            -44211 => 'The API key is invalid.',
            -44212 => 'The API key has expired.'
        ];

        /**
         * Feld status der Geräteliste (Doku: 0 Disconnected, 1 Connected, 2 Pending, 3 Heartbeat Missed, 4 Isolated).
         *
         * @var array<int,string>
         */
        public const DeviceStatus = [
            0 => 'Disconnected',
            1 => 'Connected',
            2 => 'Pending',
            3 => 'Heartbeat missed',
            4 => 'Isolated',
            5 => 'Rebooting',
            6 => 'Upgrading',
            7 => 'Provisioning'
        ];

        /**
         * Fehlercodes, die auf ungültige Zugangsdaten hinweisen.
         *
         * @var int[]
         */
        public const AuthErrorCodes = [-44106, -44111, -44113, -44114, -44116, -44211, -44212];

        /**
         * Schlüssel, deren Werte nie im Klartext im Debug erscheinen dürfen.
         *
         * @var string[]
         */
        public const SensitiveKeys = [
            'accesstoken', 'refreshtoken', 'access_token', 'refresh_token',
            'client_secret', 'clientsecret', 'apikey', 'api_key',
            'password', 'shardedsecret', 'shardsecret', 'secret', 'authorization'
        ];

        /**
         * Zusätzlich in Testdaten entfernte Schlüssel (Seriennummern, WLAN-Schlüssel, Zugangsdaten der WAN-Verbindung).
         *
         * @var string[]
         */
        public const AnonymizeKeys = [
            'sn', 'serialnumber', 'devicesn', 'hwid', 'fwid', 'psk', 'pskkey', 'wpakey', 'username', 'pppoeusername', 'pppoepassword', 'imei', 'imsi', 'iccid'
        ];

        /**
         * Kennt der Controller die Abfrage nicht (-1600, z.B. ältere Controller ohne api-version v2)?
         *
         * @param array $Response Antwort von RequestToIOSilent (mit Flow::Code bei Fehlern des Controllers)
         */
        public static function IsUnsupported(array $Response): bool
        {
            return ($Response[\Omada\Flow::Code] ?? 0) === self::UnsupportedPath;
        }

        /**
         * Wirksamer Gerätestatus (Werte von DeviceStatus) aus status und detailStatus der Geräteliste.
         * Der Controller lässt status während Neustart und Firmware-Update auf 1 (live: EAP-Neustart mit
         * status 1, detailStatus 13). detailStatus laut Doku: 0/1 Disconnected, 10/11/50 Provisioning/Configuring,
         * 12 Upgrading, 13 Rebooting, 14–17 Connected, 20–27 Pending/Adopting, 30–33 Heartbeat Missed, 40/41 Isolated.
         */
        public static function EffectiveStatus(mixed $Status, mixed $DetailStatus): ?int
        {
            if (is_numeric($DetailStatus)) {
                $Detail = (int) $DetailStatus;
                $Map = match (true) {
                    $Detail === 0, $Detail === 1                   => 0,
                    $Detail === 10, $Detail === 11, $Detail === 50 => 7,
                    $Detail === 12                                 => 6,
                    $Detail === 13                                 => 5,
                    $Detail >= 14 && $Detail <= 17                 => 1,
                    $Detail >= 20 && $Detail <= 27                 => 2,
                    $Detail >= 30 && $Detail <= 33                 => 3,
                    $Detail === 40, $Detail === 41                 => 4,
                    default                                        => null
                };
                if ($Map !== null) {
                    return $Map;
                }
            }
            return is_numeric($Status) ? (int) $Status : null;
        }

        /**
         * Liefert den englischen Text zu einem Fehlercode oder den Text des Controllers.
         */
        public static function ErrorText(int $Code, string $ControllerMessage = ''): string
        {
            if (array_key_exists($Code, self::ErrorCodes)) {
                return self::ErrorCodes[$Code];
            }
            return $ControllerMessage !== '' ? $ControllerMessage : 'Unknown error.';
        }

        /**
         * Prüft, ob ein Fehlercode ungültige Zugangsdaten bedeutet.
         */
        public static function IsAuthError(int $Code): bool
        {
            return in_array($Code, self::AuthErrorCodes, true);
        }

        /**
         * Anonymisiert Rohdaten für Testdaten von Nutzern.
         * - Werte sensibler Schlüssel (SensitiveKeys, AnonymizeKeys) werden entfernt.
         * - MAC-Adressen werden einheitlich durch Platzhalter 02-00-00-00-00-NN ersetzt (Bezüge bleiben erhalten).
         * - Öffentliche IPv4-Adressen werden durch 203.0.113.N, globale IPv6-Adressen durch 2001:db8::N ersetzt.
         *   Private Adressen (LAN) bleiben erhalten, außer IPv6-Adressen mit EUI-64-Schnittstellenkennung (…ff:fe…):
         *   Sie enthalten die MAC-Adresse und werden durch fe80::N (link-local) bzw. fd00::N ersetzt.
         *
         * @param array $Map Zuordnung Original => Ersatz (über mehrere Aufrufe gleich halten)
         */
        public static function Anonymize(mixed $Data, array &$Map = []): mixed
        {
            if (is_array($Data)) {
                foreach ($Data as $Key => $Value) {
                    if (is_string($Key) && (in_array(strtolower($Key), self::SensitiveKeys, true) || in_array(strtolower($Key), self::AnonymizeKeys, true))) {
                        $Data[$Key] = '***';
                    } else {
                        $Data[$Key] = self::Anonymize($Value, $Map);
                    }
                }
                return $Data;
            }
            if (!is_string($Data)) {
                return $Data;
            }
            $Data = (string) preg_replace_callback('/\b[0-9A-Fa-f]{2}([-:])(?:[0-9A-Fa-f]{2}\1){4}[0-9A-Fa-f]{2}\b/', function (array $Match) use (&$Map): string
            {
                $Key = 'mac:' . strtoupper(str_replace(':', '-', $Match[0]));
                if (!isset($Map[$Key])) {
                    $Map[$Key] = sprintf('02-00-00-00-%02X-%02X', intdiv(count($Map), 256) % 256, count($Map) % 256);
                }
                return $Map[$Key];
            }, $Data);
            $Data = (string) preg_replace_callback('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', function (array $Match) use (&$Map): string
            {
                $Ip = $Match[0];
                if ((filter_var($Ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) || (filter_var($Ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false)) {
                    return $Ip;
                }
                $Key = 'ip:' . $Ip;
                if (!isset($Map[$Key])) {
                    $Map[$Key] = '203.0.113.' . ((count($Map) % 254) + 1);
                }
                return $Map[$Key];
            }, $Data);
            if (str_contains($Data, ':') && (filter_var($Data, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false)) {
                $Key = 'ip6:' . strtolower($Data);
                if (filter_var($Data, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    $Map[$Key] ??= '2001:db8::' . dechex(count($Map) + 1);
                } elseif (self::IsEui64($Data)) {
                    $Map[$Key] ??= (str_starts_with(strtolower($Data), 'fe80:') ? 'fe80::' : 'fd00::') . dechex(count($Map) + 1);
                }
                $Data = $Map[$Key] ?? $Data;
            }
            return $Data;
        }

        /**
         * Ersetzt die Werte sensibler Schlüssel rekursiv durch einen Platzhalter mit Längenangabe.
         */
        public static function MaskSensitive(mixed $Data): mixed
        {
            if (!is_array($Data)) {
                return $Data;
            }
            foreach ($Data as $Key => $Value) {
                if (is_string($Key) && in_array(strtolower($Key), self::SensitiveKeys, true)) {
                    $Data[$Key] = is_string($Value) ? '***(' . strlen($Value) . ')' : '***';
                } elseif (is_array($Value)) {
                    $Data[$Key] = self::MaskSensitive($Value);
                }
            }
            return $Data;
        }

        /**
         * Zerlegt eine Syslog-Zeile des Controllers (RFC 5424, Zeitstempel mit Leerzeichen)
         * oder eines Geräts (RFC 3164).
         *
         * Beispiele (Live-Mitschnitt Controller 6.4.0.33):
         *   <142>1 2026-12-01 16:51:33 Omada Controller-DragonHouse - - - [client:98-E0-…] … went online on [ap:…] …
         *   <6>Dec  1 16:51:15 192.168.201.163 [1796140275.40] AP MAC=…
         *
         * @return array|null ['Priority' => int, 'Host' => string, 'Message' => string] oder null
         */
        public static function ParseSyslog(string $Line): ?array
        {
            $Line = rtrim($Line, "\r\n\0 ");
            if (preg_match('/^<(\d{1,3})>1 \d{4}-\d{2}-\d{2}[ T][0-9:.]+\S* (.+?) - - - (.*)$/s', $Line, $Match)) {
                return ['Priority' => (int) $Match[1], 'Host' => $Match[2], 'Message' => $Match[3]];
            }
            if (preg_match('/^<(\d{1,3})>[A-Z][a-z]{2} [ \d]\d \d{2}:\d{2}:\d{2} (\S+) (.*)$/s', $Line, $Match)) {
                return ['Priority' => (int) $Match[1], 'Host' => $Match[2], 'Message' => $Match[3]];
            }
            return null;
        }

        /**
         * Lesbarer Text einer Syslog-Meldung des Controllers.
         * Bedienvorgänge sendet der Controller als JSON (`{"details":{},"operation":"…"}`), davon zählt nur `operation`.
         */
        public static function EventText(string $Message): string
        {
            if (str_starts_with(ltrim($Message), '{')) {
                $Json = json_decode($Message, true);
                if (is_array($Json) && is_string($Json['operation'] ?? null) && ($Json['operation'] !== '')) {
                    return $Json['operation'];
                }
            }
            return $Message;
        }

        /**
         * Ermittelt die Site aus dem Host-Feld des Controllers („<Controllername>-<Sitename>“).
         *
         * @param array<string,string> $SiteMap Sitename => siteId
         *
         * @return string siteId oder leer
         */
        public static function SiteIdFromSyslogHost(string $Host, array $SiteMap): string
        {
            // Längste passende Site zuerst, falls ein Sitename Teil eines anderen ist.
            uksort($SiteMap, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a));
            foreach ($SiteMap as $Name => $SiteId) {
                if (str_ends_with($Host, '-' . $Name)) {
                    return (string) $SiteId;
                }
            }
            return '';
        }

        /**
         * Wertet Online-/Offline-Meldungen von Clients aus.
         *
         * @return array|null ['Client' => MAC, 'Online' => bool, 'Device' => MAC des AP/Switch oder leer]
         */
        public static function ParseClientEvent(string $Message): ?array
        {
            if (!preg_match('/\[client:([0-9A-Fa-f]{2}(?:-[0-9A-Fa-f]{2}){5})\].*?went (online|offline)/', $Message, $Match)) {
                return null;
            }
            $Device = preg_match('/\[(?:ap|switch|gateway):([0-9A-Fa-f]{2}(?:-[0-9A-Fa-f]{2}){5})\]/', $Message, $DeviceMatch) ? strtoupper($DeviceMatch[1]) : '';
            return ['Client' => strtoupper($Match[1]), 'Online' => $Match[2] === 'online', 'Device' => $Device];
        }

        /**
         * Normalisiert die Adresse des Controllers (ohne abschließenden Schrägstrich).
         */
        public static function NormalizeHost(string $Host): string
        {
            return rtrim(trim($Host), '/');
        }

        /**
         * Baut die URL einer API-Anfrage.
         *
         * @param string $Path Pfad relativ zu /openapi/v1/{omadacId}/
         */
        public static function BuildApiUrl(string $Host, string $OmadaId, string $Path): string
        {
            return self::NormalizeHost($Host) . self::BasePath . 'v1/' . $OmadaId . '/' . ltrim($Path, '/');
        }

        /**
         * Baut die URL einer Token-Anfrage.
         *
         * @param array<string,string> $Query
         */
        public static function BuildTokenUrl(string $Host, array $Query): string
        {
            return self::NormalizeHost($Host) . self::BasePath . self::TokenPath . '?' . http_build_query($Query);
        }

        /**
         * Prüft eine Antwort der Open API und liefert das Feld 'result'.
         *
         * @throws AuthException bei Anmeldefehlern
         * @throws ApiException  bei sonstigen Fehlern
         */
        public static function ParseResponse(string $Body): mixed
        {
            $Data = json_decode($Body, true);
            if (!is_array($Data) || !array_key_exists(self::ErrorCode, $Data)) {
                throw new ApiException('Invalid answer from controller.');
            }
            $Code = (int) $Data[self::ErrorCode];
            if ($Code !== 0) {
                $Text = self::ErrorText($Code, (string) ($Data[self::Message] ?? ''));
                if (self::IsAuthError($Code) || ($Code === self::AccessTokenExpired)) {
                    throw new AuthException($Text, $Code);
                }
                throw new ApiException($Text, $Code);
            }
            return $Data[self::Result] ?? null;
        }

        /**
         * IPv6-Adresse mit EUI-64-Schnittstellenkennung (aus der MAC gebildet, Bytes 11/12 = ff fe).
         */
        private static function IsEui64(string $Ip): bool
        {
            $Bin = @inet_pton($Ip);
            return is_string($Bin) && (strlen($Bin) === 16) && ($Bin[11] === "\xff") && ($Bin[12] === "\xfe");
        }
    }
}

namespace Omada\IO
{
    class Property
    {
        public const Open = 'Open';
        public const Host = 'Host';
        public const OmadaId = 'OmadaId';
        public const AuthMode = 'AuthMode';
        public const ClientId = 'ClientId';
        public const ClientSecret = 'ClientSecret';
        public const ApiKey = 'ApiKey';
        public const VerifySSL = 'VerifySSL';
        public const Interval = 'Interval';
    }

    /**
     * Werte der Eigenschaft AuthMode.
     */
    class AuthMode
    {
        public const ClientCredentials = 0;
        public const ApiKey = 1;
    }

    /**
     * Syslog des Controllers (Push über den UDP Socket als Parent).
     */
    class Syslog
    {
        /** Vorgeschlagener UDP-Port (514 erfordert unter Linux Root-Rechte). */
        public const DefaultPort = 5514;

        /** Verzögerung des Abfragezyklus nach einem Ereignis in ms (bündelt mehrere Ereignisse). */
        public const PollDelay = 2000;

        /** Zustand des Remote-Loggings einer Site aus Sicht dieser Instanz. */
        public const TargetOff = 0;
        public const TargetThis = 1;
        public const TargetOther = 2;

        /** Name der Liste im Formular der IO. */
        public const TargetList = 'SyslogSites';

        /**
         * Ereignisse für Verbinden und Trennen der Clients (Keys aus sites/{s}/site/log-notification, api-version v2):
         * LAN-Client verbunden/getrennt, WLAN-Client verbunden/getrennt. Nur aktivierte Ereignisse sendet der Controller per Syslog.
         */
        public const ClientEventKeys = ['L_C_CONN', 'L_C_DISCONN', 'AP_C_OK', 'W_C_DISCONN'];

        /**
         * Liefert die abgeschalteten Client-Ereignisse.
         *
         * @param array $EventNotifications Feld eventNotifications (key, shortMsg, enable, email, webhook)
         *
         * @return string[] Kurztexte (shortMsg, sonst key) der Ereignisse mit enable = false
         */
        public static function DisabledClientEvents(array $EventNotifications): array
        {
            $Disabled = [];
            foreach ($EventNotifications as $Event) {
                if (in_array($Event['key'] ?? '', self::ClientEventKeys, true) && (($Event['enable'] ?? true) === false)) {
                    $Disabled[] = (string) (($Event['shortMsg'] ?? '') !== '' ? $Event['shortMsg'] : $Event['key']);
                }
            }
            return $Disabled;
        }

        /**
         * Vergleicht das Remote-Logging einer Site (`remoteLog` aus GET sites/{s}/remote-logging) mit dieser Instanz.
         *
         * @return int TargetOff, TargetThis oder TargetOther
         */
        public static function TargetState(array $RemoteLog, string $Host, int $Port): int
        {
            if (!($RemoteLog['enable'] ?? false)) {
                return self::TargetOff;
            }
            return ((($RemoteLog['host'] ?? '') === $Host) && ((int) ($RemoteLog['port'] ?? 0) === $Port))
                ? self::TargetThis
                : self::TargetOther;
        }

        /**
         * Text des Ziels für die Anzeige („Host:Port“, leer wenn aus).
         */
        public static function TargetText(array $RemoteLog): string
        {
            if (!($RemoteLog['enable'] ?? false)) {
                return '';
            }
            return ($RemoteLog['host'] ?? '') . ':' . (int) ($RemoteLog['port'] ?? 0);
        }
    }

    class Attribute
    {
        // Werte unverändert lassen, sonst gehen gespeicherte Tokens verloren.
        public const AccessToken = 'accessToken';
        public const RefreshToken = 'refreshToken';
        public const TokenExpires = 'TokenExpires';
        /** Zuletzt eingerichtetes Syslog-Ziel als JSON {"Host":…, "Port":…}, leer = keins (wird repliziert). */
        public const SyslogTarget = 'SyslogTarget';
    }

    class Timer
    {
        public const Poll = 'Poll';
    }

    class Locks
    {
        public const Token = 'Token';
    }
}

namespace Omada\Clients
{
    use Omada\Presentation;

    /**
     * Eigenschaften der Clients-Instanz.
     */
    class Property
    {
        public const SiteId = 'SiteId';
        public const Tracked = 'Tracked';
        public const ClientDetails = 'ClientDetails';
    }

    /**
     * Pfade der Open API (relativ zu sites/{siteId}/) und Aktionen der Kachel.
     */
    class Api
    {
        public const Block = 'clients/%s/block';
        public const Unblock = 'clients/%s/unblock';
        public const Reconnect = 'clients/%s/reconnect';
        public const Clients = 'clients';

        /**
         * Bekannte Clients inkl. offline per GET (api v1, getGridKnownClients). Ersatz, wenn der Controller
         * POST v2 nicht kennt (-1600): ohne Hersteller und Verbindung, aber mit Kennzeichen block.
         */
        public const KnownClients = 'insight/clients';

        /** scope der Client-Abfrage (POST, api-version v2): 0 = alle, 1 = online, 2 = offline, 3 = gesperrt. */
        public const ScopeAll = 0;
        public const ScopeBlocked = 3;

        /** Timer zum Lesen der gesperrten Clients. */
        public const Timer = 'Blocked';

        /** Intervall der Abfrage gesperrter Clients in Sekunden. */
        public const Interval = 300;

        /** Verzögerung der ersten Abfrage gesperrter Clients in Millisekunden. */
        public const StartDelay = 2000;

        /** Aktionen der Kachel (Wert = MAC). */
        public const TileBlock = 'TileBlock';
        public const TileUnblock = 'TileUnblock';
        public const TileReconnect = 'TileReconnect';
    }

    /**
     * Client-Listen für die Kachel (ohne Symcon).
     */
    class ClientList
    {
        /** Funkbänder je radioId laut Doku (0 = 2,4 GHz, 1 = 5 GHz-1, 2 = 5 GHz-2, 3 = 6 GHz). */
        private const Bands = [0 => '2.4 GHz', 1 => '5 GHz', 2 => '5 GHz-2', 3 => '6 GHz'];

        /**
         * Online-Clients kompakt (Liste aus GET sites/{siteId}/clients).
         *
         * @return array Liste [name, mac, wireless, device, port, band, ssid, signal, rssi, uptime, guest, blockable]
         */
        public static function Online(array $Clients): array
        {
            $Result = [];
            foreach ($Clients as $Client) {
                $Mac = Presence::NormalizeMac((string) ($Client['mac'] ?? ''));
                if (($Mac === '') || (($Client['active'] ?? true) !== true)) {
                    continue;
                }
                $Wireless = (bool) ($Client['wireless'] ?? false);
                $Result[] = [
                    'name'      => (string) ($Client['name'] ?? $Mac),
                    'mac'       => $Mac,
                    'wireless'  => $Wireless,
                    'device'    => (string) ($Wireless ? ($Client['apName'] ?? '') : ($Client['switchName'] ?? ($Client['gatewayName'] ?? ''))),
                    'port'      => (!$Wireless && is_numeric($Client['port'] ?? null)) ? (int) $Client['port'] : null,
                    'band'      => $Wireless ? (self::Bands[(int) ($Client['radioId'] ?? -1)] ?? '') : '',
                    'ssid'      => (string) ($Client['ssid'] ?? ''),
                    'signal'    => is_numeric($Client['signalLevel'] ?? null) ? (int) $Client['signalLevel'] : null,
                    'rssi'      => is_numeric($Client['rssi'] ?? null) ? (int) $Client['rssi'] : null,
                    'uptime'    => is_numeric($Client['uptime'] ?? null) ? (int) $Client['uptime'] : null,
                    'guest'     => (bool) ($Client['guest'] ?? false),
                    // Der Controller verbietet das Sperren mancher Clients (z.B. sich selbst): blockDisable
                    'blockable' => !(bool) ($Client['blockDisable'] ?? false)
                ];
            }
            // Clients mit Namen zuerst, unbenannte (Name = MAC) ans Ende
            usort($Result, fn ($A, $B) => [$A['name'] === $A['mac'], strtolower($A['name'])] <=> [$B['name'] === $B['mac'], strtolower($B['name'])]);
            return $Result;
        }

        /**
         * Gesperrte Clients (POST sites/{siteId}/clients mit scope 3).
         *
         * @return array Liste [name, mac]
         */
        public static function Blocked(array $Clients): array
        {
            $Result = [];
            foreach ($Clients as $Client) {
                $Mac = Presence::NormalizeMac((string) ($Client['mac'] ?? ''));
                if ($Mac !== '') {
                    $Result[] = ['name' => (string) ($Client['name'] ?? $Mac), 'mac' => $Mac];
                }
            }
            usort($Result, fn ($A, $B) => strcasecmp($A['name'], $B['name']));
            return $Result;
        }

        /**
         * Gesperrte Clients aus der Liste der bekannten Clients (GET insight/clients, Feld block).
         *
         * @return array Liste [name, mac]
         */
        public static function BlockedFromKnown(array $Known): array
        {
            return self::Blocked(array_filter($Known, fn ($Client) => ($Client['block'] ?? false) === true));
        }
    }

    /**
     * Felder einer Zeile der Liste Tracked (Eigenschaft) bzw. der Formularliste.
     */
    class Row
    {
        public const MAC = 'MAC';
        public const Name = 'Name';
        public const Track = 'Track';
        public const Type = 'Type';
        public const Connection = 'Connection';
    }

    /**
     * Anwesenheit einzelner Clients.
     */
    /**
     * Details der überwachten Clients (Option ClientDetails): verbunden mit, Signal, online seit.
     * Quelle ist die Online-Liste aus dem Polling der IO (keine zusätzlichen Abfragen).
     */
    class ClientDetails
    {
        public const Connection = 'ClientConnection';
        public const Signal = 'ClientSignal';
        public const OnlineSince = 'ClientOnlineSince';

        /** Erste Position der Detailvariablen (je Client drei Positionen). */
        public const Position = 1000;

        /** Sprünge der Startzeit unter diesem Wert ignorieren (uptime und Abfragezeit weichen ab). */
        public const SinceTolerance = 120;

        /**
         * Idents der Detailvariablen eines Clients.
         *
         * @return string[] [Connection, Signal, OnlineSince]
         */
        public static function Idents(string $Mac): array
        {
            $Mac = str_replace('-', '', Presence::NormalizeMac($Mac));
            return [self::Connection . $Mac, self::Signal . $Mac, self::OnlineSince . $Mac];
        }

        /**
         * Prüft, ob ein Ident zu den Detailvariablen gehört.
         */
        public static function IsDetailIdent(string $Ident): bool
        {
            return str_starts_with($Ident, self::Connection) || str_starts_with($Ident, self::Signal) || str_starts_with($Ident, self::OnlineSince);
        }

        /**
         * Details der gesuchten Clients, die online sind.
         *
         * @param array $Clients Liste aus GET sites/{siteId}/clients
         * @param array $Macs    gesuchte MACs (AA-BB-CC-DD-EE-FF)
         * @param int   $Now     aktuelle Zeit (für online seit = Now - uptime)
         *
         * @return array MAC => [wireless, device, port, ssid, band, rssi (dBm|null), since (Zeitstempel|null)]
         */
        public static function Values(array $Clients, array $Macs, int $Now): array
        {
            $Result = [];
            foreach (ClientList::Online($Clients) as $Client) {
                if (!in_array($Client['mac'], $Macs, true)) {
                    continue;
                }
                $Result[$Client['mac']] = [
                    'wireless' => $Client['wireless'],
                    'device'   => $Client['device'],
                    'port'     => $Client['port'],
                    'ssid'     => $Client['ssid'],
                    'band'     => $Client['band'],
                    'rssi'     => $Client['rssi'],
                    'since'    => ($Client['uptime'] !== null) ? $Now - $Client['uptime'] : null
                ];
            }
            return $Result;
        }

        /**
         * Text „verbunden mit“: WLAN „AP · SSID · Band“, LAN „Switch · Port n“.
         *
         * @param string $PortText übersetztes „Port %d“
         */
        public static function ConnectionText(array $Details, string $PortText): string
        {
            if ($Details['wireless']) {
                return implode(' · ', array_filter([$Details['device'], $Details['ssid'], $Details['band']], fn ($Part) => $Part !== ''));
            }
            $Parts = array_filter([$Details['device']], fn ($Part) => $Part !== '');
            if ($Details['port'] !== null) {
                $Parts[] = sprintf($PortText, $Details['port']);
            }
            return implode(' · ', $Parts);
        }
    }

    class Presence
    {
        /** Ident-Präfix der Anwesenheitsvariablen (Ident = Präfix + MAC ohne Trennzeichen). */
        public const IdentPrefix = 'Presence';

        /** Position der ersten Anwesenheitsvariable (nach den Zählern). */
        public const Position = 10;

        /** Farben der Wertanzeige. */
        private const Green = 0x19D400;
        private const Grey = 0x808080;

        /**
         * MAC in der Schreibweise der API (AA-BB-CC-DD-EE-FF), leer wenn ungültig.
         */
        public static function NormalizeMac(string $Mac): string
        {
            $Hex = strtoupper((string) preg_replace('/[^0-9A-Fa-f]/', '', $Mac));
            return (strlen($Hex) === 12) ? implode('-', str_split($Hex, 2)) : '';
        }

        /**
         * Ident der Anwesenheitsvariable eines Clients.
         */
        public static function Ident(string $Mac): string
        {
            return self::IdentPrefix . str_replace('-', '', self::NormalizeMac($Mac));
        }

        /**
         * Darstellung der Anwesenheit; Beschriftungen werden vom Modul übersetzt.
         */
        public static function Presentation(string $Absent, string $Present): array
        {
            return [
                'PRESENTATION' => Presentation::ValuePresentation,
                'ICON'         => 'circle-check',
                'OPTIONS'      => json_encode([
                    [...Presentation::Option, 'Value' => false, 'Caption' => $Absent, 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Grey],
                    [...Presentation::Option, 'Value' => true, 'Caption' => $Present, 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Green]
                ])
            ];
        }

        /**
         * Prüft, ob jede Zeile der Eigenschaft Tracked eine gültige MAC enthält.
         * Fehlt sie (z.B. Spalte im Formular nicht gespeichert), dürfen keine Variablen gelöscht werden.
         */
        public static function IsComplete(string $Json): bool
        {
            $Rows = json_decode($Json, true);
            if (!is_array($Rows)) {
                return $Json === '';
            }
            foreach ($Rows as $Row) {
                if (!is_array($Row) || self::NormalizeMac((string) ($Row[Row::MAC] ?? '')) === '') {
                    return false;
                }
            }
            return true;
        }

        /**
         * Überwachte Clients aus der Eigenschaft Tracked.
         *
         * @return array MAC => Name (nur Zeilen mit Haken und gültiger MAC)
         */
        public static function TrackedClients(string $Json): array
        {
            $Result = [];
            foreach (json_decode($Json, true) ?: [] as $Row) {
                $Mac = self::NormalizeMac((string) ($Row[Row::MAC] ?? ''));
                if (($Mac !== '') && (bool) ($Row[Row::Track] ?? false)) {
                    $Result[$Mac] = trim((string) ($Row[Row::Name] ?? '')) ?: $Mac;
                }
            }
            return $Result;
        }

        /**
         * Anwesenheit der überwachten Clients aus der Online-Liste (GET sites/{siteId}/clients).
         *
         * @param array $Clients Einträge der Online-Liste
         * @param array $Macs    überwachte MACs
         *
         * @return array MAC => anwesend
         */
        public static function FromOnlineList(array $Clients, array $Macs): array
        {
            $Result = array_fill_keys($Macs, false);
            foreach ($Clients as $Client) {
                $Mac = self::NormalizeMac((string) ($Client['mac'] ?? ''));
                if (array_key_exists($Mac, $Result) && (($Client['active'] ?? true) === true)) {
                    $Result[$Mac] = true;
                }
            }
            return $Result;
        }

        /**
         * Ersatz für POST v2 (alle bekannten Clients) bei Controllern, die ihn nicht kennen (-1600):
         * Online-Clients (GET clients, vollständige Einträge) plus bekannte Clients aus GET insight/clients,
         * die nicht online sind (als offline). Ergebnis im Format von POST v2 für FormRows.
         *
         * @param array $Online  Einträge aus GET sites/{siteId}/clients
         * @param array $Known   Einträge aus GET sites/{siteId}/insight/clients (leer, wenn nicht verfügbar)
         */
        public static function MergeKnown(array $Online, array $Known): array
        {
            $Result = [];
            foreach ($Online as $Client) {
                $Mac = self::NormalizeMac((string) ($Client['mac'] ?? ''));
                if ($Mac !== '') {
                    $Result[$Mac] = array_merge($Client, ['mac' => $Mac, 'active' => true]);
                }
            }
            foreach ($Known as $Client) {
                $Mac = self::NormalizeMac((string) ($Client['mac'] ?? ''));
                if (($Mac !== '') && !array_key_exists($Mac, $Result)) {
                    $Result[$Mac] = ['mac' => $Mac, 'name' => (string) ($Client['name'] ?? $Mac), 'wireless' => (bool) ($Client['wireless'] ?? false), 'active' => false];
                }
            }
            return array_values($Result);
        }

        /**
         * Baut die Zeilen der Formularliste: alle dem Controller bekannten Clients plus
         * überwachte, die der Controller nicht mehr kennt. Haken aus der Eigenschaft.
         *
         * @param array  $Known    Einträge aus POST sites/{siteId}/clients (api-version v2, inkl. offline)
         * @param array  $Tracked  MAC => Name (TrackedClients)
         * @param array  $Texts    Übersetzte Texte: Wireless, Wired, Offline, Unknown
         */
        public static function FormRows(array $Known, array $Tracked, array $Texts): array
        {
            $Rows = [];
            foreach ($Known as $Client) {
                $Mac = self::NormalizeMac((string) ($Client['mac'] ?? ''));
                if ($Mac === '') {
                    continue;
                }
                $Wireless = (bool) ($Client['wireless'] ?? false);
                if (($Client['active'] ?? false) === true) {
                    $Device = (string) ($Wireless ? ($Client['apName'] ?? '') : ($Client['switchName'] ?? ($Client['gatewayName'] ?? '')));
                    $Connection = trim(($Wireless ? $Texts['Wireless'] : $Texts['Wired']) . ' ' . $Device);
                } else {
                    $Connection = $Texts['Offline'];
                }
                $Rows[$Mac] = [
                    Row::Track      => array_key_exists($Mac, $Tracked),
                    Row::Name       => (string) ($Client['name'] ?? $Mac),
                    Row::MAC        => $Mac,
                    // Der Controller meldet unbekannte Werte als 'Unknown'.
                    Row::Type       => implode(' ', array_diff([(string) ($Client['vendor'] ?? ''), (string) ($Client['deviceType'] ?? '')], ['', 'Unknown'])),
                    Row::Connection => $Connection
                ];
            }
            foreach ($Tracked as $Mac => $Name) {
                if (!array_key_exists($Mac, $Rows)) {
                    $Rows[$Mac] = [Row::Track => true, Row::Name => $Name, Row::MAC => $Mac, Row::Type => '', Row::Connection => $Texts['Unknown']];
                }
            }
            // Überwachte zuerst, dann nach Name.
            uasort($Rows, fn ($A, $B) => [!$A[Row::Track], strtolower($A[Row::Name])] <=> [!$B[Row::Track], strtolower($B[Row::Name])]);
            return array_values($Rows);
        }
    }

    /**
     * Idents und Definitionen der Statusvariablen der Clients-Instanz.
     */
    class Variables
    {
        public const Online = 'Online';
        public const Wireless = 'Wireless';
        public const Wired = 'Wired';
        public const Guests = 'Guests';

        public const Definitions = [
            self::Online   => ['Clients online', 1, 'list'],
            self::Wireless => ['Wireless clients', 2, 'wifi'],
            self::Wired    => ['Wired clients', 3, 'list'],
            self::Guests   => ['Guests', 4, 'list']
        ];

        /**
         * Darstellung der Zähler.
         */
        public static function Presentation(string $Icon): array
        {
            return ['PRESENTATION' => Presentation::ValuePresentation, 'ICON' => $Icon];
        }

        /**
         * Zählt die Online-Clients einer Site (Liste aus GET sites/{siteId}/clients).
         *
         * @return array Ident => Anzahl
         */
        public static function Count(array $Clients): array
        {
            $Values = array_fill_keys(array_keys(self::Definitions), 0);
            foreach ($Clients as $Client) {
                if (($Client['active'] ?? true) !== true) {
                    continue;
                }
                $Values[self::Online]++;
                $Values[((bool) ($Client['wireless'] ?? false)) ? self::Wireless : self::Wired]++;
                if ((bool) ($Client['guest'] ?? false)) {
                    $Values[self::Guests]++;
                }
            }
            return $Values;
        }
    }
}

namespace Omada\Discovery
{
    /**
     * Suche nach Omada Controllern (Protokoll der Omada-App, live ermittelt 2026-12-02 mit Controller 6.4.0.33).
     *
     * Anfrage: Broadcast an UDP-Port 27001, 4 Byte Länge (big-endian) + JSON mit öffentlichem RSA-Schlüssel des Absenders.
     * Antwort: Unicast, 4 Byte Länge + JSON {version, key, load}; key = RSA-OAEP-verschlüsselt (32 Byte:
     * AES-128-Schlüssel + IV), load = AES-128-CBC-verschlüsseltes JSON mit id (Omada-ID), ip, httpsPort, name, version, …
     */
    class Discovery
    {
        public const Port = 27001;

        /** Erste Controller-Version mit Open API (Release Note OC300, Controller 5.12.9; TP-Link-Forum). */
        public const MinOpenApiVersion = '5.12';

        /** API-Version, die die Omada-App (2026) meldet. */
        public const ApiProtocol = '1.14.0';

        /** Wartezeit auf Antworten in Sekunden. */
        public const Timeout = 2;

        /**
         * Suchanfrage mit dem öffentlichen Schlüssel (PEM) des Absenders.
         */
        public static function Request(string $PublicKey): string
        {
            $Json = (string) json_encode([
                'params'       => [[
                    'apiProtocol'                    => self::ApiProtocol,
                    'key'                            => $PublicKey,
                    'supportControllerManagedBridge' => 0,
                    'supportGateway'                 => 0,
                    'version'                        => 1
                ]],
                'request_type' => 2
            ], JSON_UNESCAPED_SLASHES);
            return pack('N', strlen($Json)) . $Json;
        }

        /**
         * Entschlüsselt die Antwort eines Controllers.
         *
         * @return array|null Daten des Controllers (id, ip, httpsPort, name, version, …), null wenn ungültig
         */
        public static function ParseResponse(string $Buffer, \OpenSSLAsymmetricKey $PrivateKey): ?array
        {
            if (strlen($Buffer) < 5) {
                return null;
            }
            $Data = json_decode(substr($Buffer, 4), true);
            if (!is_array($Data) || !is_string($Data['key'] ?? null) || !is_string($Data['load'] ?? null)) {
                return null;
            }
            $EncryptedKey = base64_decode($Data['key'], true);
            $Load = base64_decode($Data['load'], true);
            if (($EncryptedKey === false) || ($Load === false) || !openssl_private_decrypt($EncryptedKey, $Secret, $PrivateKey, OPENSSL_PKCS1_OAEP_PADDING)) {
                return null;
            }
            if (strlen($Secret) !== 32) {
                return null;
            }
            $Plain = openssl_decrypt($Load, 'aes-128-cbc', substr($Secret, 0, 16), OPENSSL_RAW_DATA, substr($Secret, 16, 16));
            $Result = ($Plain === false) ? null : json_decode($Plain, true);
            return (is_array($Result) && is_string($Result['id'] ?? null) && is_string($Result['ip'] ?? null)) ? $Result : null;
        }

        /**
         * Adresse für die Omada IO (https://ip:port).
         */
        /**
         * true, wenn der Controller laut gemeldeter Version eine Open API hat. Ohne Version: true (nicht bekannt, nicht sperren).
         */
        public static function SupportsOpenApi(string $Version): bool
        {
            if (!preg_match('/^\d+(\.\d+)*/', trim($Version), $Match)) {
                return true;
            }
            return version_compare($Match[0], self::MinOpenApiVersion, '>=');
        }

        public static function HostUrl(array $Controller): string
        {
            return 'https://' . $Controller['ip'] . ':' . (int) ($Controller['httpsPort'] ?? 8043);
        }

        /**
         * Broadcast-Adressen der IPv4-Schnittstellen (zusätzlich zu 255.255.255.255, den Windows nur auf einer Schnittstelle sendet).
         *
         * @param array $Interfaces Ergebnis von net_get_interfaces()
         *
         * @return string[]
         */
        public static function BroadcastAddresses(array $Interfaces): array
        {
            $List = ['255.255.255.255'];
            foreach ($Interfaces as $Interface) {
                foreach ($Interface['unicast'] ?? [] as $Address) {
                    $Ip = $Address['address'] ?? '';
                    $Mask = $Address['netmask'] ?? '';
                    if ((filter_var($Ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) || (filter_var($Mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) || str_starts_with($Ip, '127.')) {
                        continue;
                    }
                    $List[] = long2ip(ip2long($Ip) | (~ip2long($Mask) & 0xFFFFFFFF));
                }
            }
            return array_values(array_unique($List));
        }
    }
}

namespace {
    require_once __DIR__ . '/OmadaDeviceLib.php';
    require_once __DIR__ . '/OmadaSiteLib.php';
    require_once __DIR__ . '/OmadaPortName.php';
    require_once __DIR__ . '/OmadaVariables.php';
}
