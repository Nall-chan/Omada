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

        // Fehlercodes mit besonderer Behandlung
        public const AccessTokenExpired = -44112;
        public const AccessTokenInvalid = -44113;
        public const RefreshTokenExpired = -44114;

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
            -39050 => 'This device does not exist.',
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
            -44200 => 'The number of webhooks has reached the limit.',
            -44201 => 'This webhook name already exists.',
            -44202 => 'This webhook entry does not exist.',
            -44203 => 'The webhook URL list must contain 1 to 3 different URLs.',
            -44210 => 'The controller does not accept this webhook address.',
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
         * Aktiviert für die Log-Keys aus $Keys Log und Webhook, alle übrigen Einträge bleiben unverändert.
         * Der Controller erwartet beim PATCH die vollständige Liste (sonst -1001); das Anzeigefeld shortMsg entfällt.
         *
         * @param array    $Notifications Liste aus log-notification (key, shortMsg, enable, email, webhook)
         * @param string[] $Keys
         *
         * @return array vollständige Liste (key, enable, email, webhook)
         */
        public static function EnableWebhookNotifications(array $Notifications, array $Keys): array
        {
            $Result = [];
            foreach ($Notifications as $Entry) {
                $Selected = in_array($Entry['key'] ?? '', $Keys, true);
                $Result[] = [
                    'key'     => (string) ($Entry['key'] ?? ''),
                    'enable'  => $Selected || (bool) ($Entry['enable'] ?? false),
                    'email'   => (bool) ($Entry['email'] ?? false),
                    'webhook' => $Selected || (bool) ($Entry['webhook'] ?? false)
                ];
            }
            return $Result;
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
        public const Webhook = 'Webhook';
        public const WebhookHost = 'WebhookHost';
        public const WebhookSecret = 'WebhookSecret';
    }

    /**
     * Webhook des Controllers (Push).
     */
    class Webhook
    {
        /** Pfad unter /hook/, ergänzt um die Instanz-ID. */
        public const HookPrefix = 'omada/';

        /** Standard-Port des Symcon Webservers. */
        public const DefaultPort = 3777;

        /** Verzögerung des Abfragezyklus nach einem Webhook in ms (bündelt mehrere Ereignisse). */
        public const PollDelay = 2000;

        /**
         * Öffentliche Platzhalter-Adresse für das Anlegen.
         * Der Controller (6.4.0.33) lehnt beim Anlegen jede Adresse aus dem LAN ab (-44210, „localhost“),
         * beim Ändern (PATCH) aber nicht. Daher anlegen mit Platzhalter und sofort ändern.
         * Vom Nutzer live ermittelt: http://1.1.1.1 wird akzeptiert.
         */
        public const PlaceholderUrl = 'http://1.1.1.1';

        /** Fehlercode, mit dem der Controller LAN-Adressen ablehnt. */
        public const LanAddressRejected = -44210;

        /** Feld des Secrets in der Nachricht des Controllers (Schreibweise laut Doku). */
        public const SecretField = 'shardSecret';

        /**
         * Log-Keys, für die der Webhook beim Einrichten aktiviert wird.
         * Alarme (alertNotifications) und Ereignisse (eventNotifications) je Site.
         */
        public const AlertKeys = ['DEV_DISCONN', 'AP_ISOLATE', 'OSG_WAN_DOWN', 'OSW_DET_LOOP', 'OSW_PB', 'POE_POWER_OVERLOAD'];
        public const EventKeys = ['DEV_CONN', 'DEV_RECONN', 'DEV_DISCONN', 'AP_ISOLATE', 'OSG_BK_WAN_UP', 'L_C_CONN', 'L_C_DISCONN', 'AP_C_OK', 'W_C_DISCONN'];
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
    }

    class Attribute
    {
        // Werte unverändert lassen, sonst gehen gespeicherte Tokens verloren.
        public const AccessToken = 'accessToken';
        public const RefreshToken = 'refreshToken';
        public const TokenExpires = 'TokenExpires';
        public const WebhookSecret = 'WebhookSecret';
        public const WebhookId = 'WebhookId';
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

        /** scope der Client-Abfrage (POST, api-version v2): 0 = alle, 1 = online, 2 = offline, 3 = gesperrt. */
        public const ScopeAll = 0;
        public const ScopeBlocked = 3;

        /** Timer zum Lesen der gesperrten Clients. */
        public const Timer = 'Blocked';

        /** Intervall der Abfrage gesperrter Clients in Sekunden. */
        public const Interval = 300;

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
                    ['Value' => false, 'Caption' => $Absent, 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Grey, 'ContentColorActive' => false],
                    ['Value' => true, 'Caption' => $Present, 'IconActive' => false, 'IconValue' => '', 'ColorActive' => true, 'ColorValue' => self::Green, 'ContentColorActive' => false]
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

namespace {
    require_once __DIR__ . '/OmadaDeviceLib.php';
    require_once __DIR__ . '/OmadaSiteLib.php';
    require_once __DIR__ . '/OmadaVariables.php';
}
