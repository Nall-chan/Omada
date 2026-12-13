<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaDiscovery {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

use Omada\Discovery\Discovery;
use Omada\GUID;

/**
 * Discovery: sucht Omada Controller im lokalen Netz (Protokoll der Omada-App, UDP-Port 27001)
 * und legt für gefundene Controller die Omada IO an (Adresse und Omada-ID vorausgefüllt, mit UDP Socket für Syslog).
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.90
 */
class OmadaDiscovery extends IPSModuleStrict
{
    use \OmadaDiscovery\DebugHelper;

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        $this->SetStatus(IS_ACTIVE);
    }

    /**
     * Interne Funktion des SDK.
     * Sucht die Controller und gleicht sie über die Omada-ID mit den vorhandenen Omada Konfiguratoren ab
     * (Omada-ID der Omada IO, an der der Konfigurator hängt; jede Omada-ID ist eindeutig).
     * Angelegt wird die Kette Konfigurator → Omada IO → UDP Socket (Syslog).
     * Omada IO ohne Konfigurator erscheinen grün: Erstellen legt nur den Konfigurator an und verbindet ihn mit der vorhandenen IO.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() === IS_CREATING) {
            return json_encode($Form);
        }
        // Vorhandene Omada IO: Omada-ID aus der Eigenschaft (leer = nicht eingetragen) und Adresse,
        // dazu die gespeicherten Rohwerte für die create-Kette (Symcon verwendet die IO nur bei gleicher Konfiguration weiter)
        $Ios = [];
        foreach (IPS_GetInstanceListByModuleID(GUID::IO) as $InstanceId) {
            $RawId = (string) IPS_GetProperty($InstanceId, \Omada\IO\Property::OmadaId);
            $RawHost = (string) IPS_GetProperty($InstanceId, \Omada\IO\Property::Host);
            // UDP Socket der IO mit seinen gespeicherten Werten, ohne Socket die Standardwerte
            $Socket = ['Open' => true, 'BindPort' => \Omada\IO\Syslog::DefaultPort];
            $SocketId = IPS_GetInstance($InstanceId)['ConnectionID'];
            if (($SocketId > 0) && (IPS_GetInstance($SocketId)['ModuleInfo']['ModuleID'] === GUID::UdpSocket)) {
                $Socket = ['Open' => (bool) IPS_GetProperty($SocketId, 'Open'), 'BindPort' => (int) IPS_GetProperty($SocketId, 'BindPort')];
            }
            $Ios[$InstanceId] = [
                'id'     => strtolower(trim($RawId)),
                'host'   => \Omada\Api\Protocol::NormalizeHost($RawHost),
                'config' => [\Omada\IO\Property::Host => $RawHost, \Omada\IO\Property::OmadaId => $RawId],
                'socket' => $Socket
            ];
        }
        // Vorhandene Konfiguratoren mit Omada-ID und Adresse ihrer Omada IO (ohne IO: leer)
        $Existing = [];
        $Unused = $Ios; // Omada IO ohne Konfigurator
        foreach (IPS_GetInstanceListByModuleID(GUID::Configurator) as $InstanceId) {
            $Parent = IPS_GetInstance($InstanceId)['ConnectionID'];
            $Existing[$InstanceId] = $Ios[$Parent] ?? ['id' => '', 'host' => ''];
            unset($Unused[$Parent]);
        }
        $Error = null;
        $Controllers = $this->Search($Error);
        $FoundIps = array_column($Controllers, 'ip');
        $Values = [];
        foreach ($Controllers as $Controller) {
            $Host = Discovery::HostUrl($Controller);
            $Row = [
                'IPAddress'  => $Controller['ip'],
                'name'       => (string) ($Controller['name'] ?? 'Omada Controller'),
                'model'      => (string) ($Controller['model'] ?? ''),
                'version'    => (string) ($Controller['version'] ?? ''),
                'instanceID' => 0,
                'create'     => [
                    [
                        'moduleID'      => GUID::Configurator,
                        'configuration' => new stdClass(),
                        'name'          => sprintf($this->Translate('Omada Configurator (%s)'), $Controller['name'] ?? $Controller['ip'])
                    ],
                    [
                        'moduleID'      => GUID::IO,
                        'configuration' => [
                            \Omada\IO\Property::Host    => $Host,
                            \Omada\IO\Property::OmadaId => $Controller['id']
                        ],
                        'name'          => sprintf($this->Translate('Omada IO (%s)'), $Controller['name'] ?? $Controller['ip'])
                    ],
                    [
                        'moduleID'      => GUID::UdpSocket,
                        'configuration' => ['Open' => true, 'BindPort' => \Omada\IO\Syslog::DefaultPort]
                    ]
                ]
            ];
            // Der erste Konfigurator an einer Omada IO mit dieser Omada-ID gehört zum Controller, weitere erscheinen unten als überzählig.
            foreach ($Existing as $InstanceId => $Io) {
                if ($Io['id'] === strtolower($Controller['id'])) {
                    unset($Existing[$InstanceId]);
                    $Row['instanceID'] = $InstanceId;
                    $Row['name'] = IPS_GetName($InstanceId);
                    break;
                }
            }
            // Ohne Konfigurator, aber mit Omada IO dieser Omada-ID: nur den Konfigurator an der vorhandenen IO anlegen
            if ($Row['instanceID'] === 0) {
                foreach ($Unused as $IoId => $Io) {
                    if ($Io['id'] === strtolower($Controller['id'])) {
                        unset($Unused[$IoId]);
                        $Row['create'] = $this->ChainForIo($Io, $Row['name']);
                        break;
                    }
                }
            }
            // Controller ohne Open API (vor 5.12): nicht zum Anlegen anbieten, die Library kann ihn nicht ansprechen.
            if (!Discovery::SupportsOpenApi($Row['version'])) {
                unset($Row['create']);
                $Row['version'] = sprintf($this->Translate('%s (no Open API)'), $Row['version']);
            }
            $Values[] = $Row;
        }
        // Übrige Omada IO ohne Konfigurator: grün, Erstellen legt den Konfigurator an der vorhandenen IO an
        foreach ($Unused as $IoId => $Io) {
            $Ip = (string) parse_url($Io['host'], PHP_URL_HOST);
            $Values[] = [
                'IPAddress'  => $Ip,
                'name'       => IPS_GetName($IoId),
                'model'      => '',
                'version'    => in_array($Ip, $FoundIps, true) ? '' : $this->Translate('Not found'),
                'instanceID' => 0,
                'create'     => $this->ChainForIo($Io, IPS_GetName($IoId))
            ];
        }
        // Übrige Konfiguratoren (IO ohne oder mit abweichender Omada-ID, ohne IO oder doppelt): ohne create, damit rot markiert
        foreach ($Existing as $InstanceId => $Io) {
            $Ip = (string) parse_url($Io['host'], PHP_URL_HOST);
            $Values[] = [
                'IPAddress'  => $Ip,
                'name'       => IPS_GetName($InstanceId),
                'model'      => '',
                'version'    => in_array($Ip, $FoundIps, true) ? '' : $this->Translate('Not found'),
                'instanceID' => $InstanceId
            ];
        }
        if ($Error !== null) {
            // Suche nicht möglich: nur den Grund melden, die Hinweise zum Netzwerk träfen nicht zu
            $Form['actions'][1]['visible'] = true;
            $Form['actions'][1]['popup']['items'][0]['caption'] = $Error;
            $Form['actions'][1]['popup']['items'][1]['visible'] = false;
        } elseif (count($Values) === 0) {
            $Form['actions'][1]['visible'] = true;
            // Hinweis auf NAT nur, wenn Symcon laut Spezialschalter hinter einem NAT läuft
            $Form['actions'][1]['popup']['items'][2]['visible'] = (bool) IPS_GetOption('NATSupport');
        }
        $Form['actions'][0]['values'] = $Values;
        return json_encode($Form);
    }

    /**
     * create-Kette für einen Konfigurator an einer vorhandenen Omada IO.
     * Die Kette ist vollständig (Konfigurator → Omada IO → UDP Socket); IO und Socket stehen mit ihrer
     * gespeicherten Konfiguration darin, damit Symcon die vorhandenen Instanzen weiterverwendet.
     *
     * @param array  $Io   Eintrag aus der Liste der Omada IO (mit 'config' und 'socket')
     * @param string $Name Bezeichnung für den Namen des Konfigurators
     */
    private function ChainForIo(array $Io, string $Name): array
    {
        return [
            [
                'moduleID'      => GUID::Configurator,
                'configuration' => new stdClass(),
                'name'          => sprintf($this->Translate('Omada Configurator (%s)'), $Name)
            ],
            [
                'moduleID'      => GUID::IO,
                'configuration' => $Io['config']
            ],
            [
                'moduleID'      => GUID::UdpSocket,
                'configuration' => $Io['socket']
            ]
        ];
    }

    /**
     * Sendet die Suchanfrage per Broadcast und sammelt die Antworten.
     *
     * @param string|null $Error Grund, falls die Suche nicht möglich war (sonst null)
     *
     * @return array Omada-ID => Daten des Controllers
     */
    private function Search(?string &$Error): array
    {
        $Key = $this->CreateKey($Error);
        if ($Key === false) {
            return [];
        }
        $Request = Discovery::Request((string) openssl_pkey_get_details($Key)['key']);
        $Socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($Socket === false) {
            $Error = $this->Translate('Symcon could not open a UDP socket for the search.') . "\r\n" . socket_strerror(socket_last_error());
            $this->SendDebug('Search', $Error, 0);
            return [];
        }
        socket_set_option($Socket, SOL_SOCKET, SO_BROADCAST, 1);
        socket_set_option($Socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 0, 'usec' => 200000]);
        @socket_bind($Socket, '0.0.0.0', 0);
        $Interfaces = function_exists('net_get_interfaces') ? (net_get_interfaces() ?: []) : [];
        foreach (Discovery::BroadcastAddresses($Interfaces) as $Address) {
            $this->SendDebug('Search', $Address . ':' . Discovery::Port, 0);
            @socket_sendto($Socket, $Request, strlen($Request), 0, $Address, Discovery::Port);
        }
        $Found = [];
        $End = microtime(true) + Discovery::Timeout;
        while (microtime(true) < $End) {
            $Buffer = '';
            $From = '';
            $Port = 0;
            if (@socket_recvfrom($Socket, $Buffer, 65535, 0, $From, $Port) === false) {
                continue;
            }
            $Controller = Discovery::ParseResponse($Buffer, $Key);
            if ($Controller === null) {
                $this->SendDebug('Invalid answer', $From, 0);
                continue;
            }
            $this->SendDebug('Found', $From . ': ' . ($Controller['name'] ?? '') . ' ' . ($Controller['version'] ?? ''), 0);
            $Found[$Controller['id']] = $Controller;
        }
        socket_close($Socket);
        return $Found;
    }

    /**
     * Erzeugt das RSA-Schlüsselpaar für die Suche.
     * Ohne nutzbare openssl.cnf scheitert openssl_pkey_new, daher immer mit der Konfiguration der Library
     * (wie BoschSHC); nur falls diese nicht lesbar ist, mit der Standardkonfiguration des Systems.
     *
     * @param string|null $Error Grund samt OpenSSL-Meldungen, falls kein Schlüssel erzeugt werden konnte
     */
    private function CreateKey(?string &$Error): \OpenSSLAsymmetricKey|false
    {
        $Options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $Key = openssl_pkey_new($Options + ['config' => dirname(__DIR__) . '/libs/openssl.cnf']);
        if ($Key === false) {
            $Messages = $this->OpenSslErrors();
            $this->SendDebug('CreateKey', implode("\r\n", $Messages), 0);
            $Key = openssl_pkey_new($Options);
            if ($Key === false) {
                $Messages = array_unique(array_merge($Messages, $this->OpenSslErrors()));
                $Error = $this->Translate('Symcon could not create a key for the search (OpenSSL).') . "\r\n" . implode("\r\n", $Messages);
                $this->SendDebug('CreateKey', $Error, 0);
            }
        }
        return $Key;
    }

    /**
     * Liest die gesammelten OpenSSL-Fehlermeldungen aus (und leert die Liste).
     *
     * @return string[]
     */
    private function OpenSslErrors(): array
    {
        $Messages = [];
        while (($Message = openssl_error_string()) !== false) {
            $Messages[] = $Message;
        }
        return $Messages;
    }
}
