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
     * Sucht die Controller und gleicht sie über die Omada-ID mit den vorhandenen Omada IO Instanzen ab (jede Omada-ID ist eindeutig).
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() === IS_CREATING) {
            return json_encode($Form);
        }
        // Vorhandene Omada IO: Omada-ID aus der Eigenschaft (leer = nicht eingetragen) und Adresse
        $Existing = [];
        foreach (IPS_GetInstanceListByModuleID(GUID::IO) as $InstanceId) {
            $Existing[$InstanceId] = [
                'id'   => strtolower(trim((string) IPS_GetProperty($InstanceId, \Omada\IO\Property::OmadaId))),
                'host' => \Omada\Api\Protocol::NormalizeHost((string) IPS_GetProperty($InstanceId, \Omada\IO\Property::Host))
            ];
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
            // Die erste Omada IO mit dieser Omada-ID gehört zum Controller, weitere erscheinen unten als überzählig.
            foreach ($Existing as $InstanceId => $Io) {
                if ($Io['id'] === strtolower($Controller['id'])) {
                    unset($Existing[$InstanceId]);
                    $Row['instanceID'] = $InstanceId;
                    $Row['name'] = IPS_GetName($InstanceId);
                    break;
                }
            }
            $Values[] = $Row;
        }
        // Übrige Omada IO (ohne oder mit abweichender Omada-ID oder doppelt): ohne create, damit rot markiert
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
