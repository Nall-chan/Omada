<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaDiscovery {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaDiscovery {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

/**
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */
class OmadaDiscovery extends IPSModuleStrict
{
    use \OmadaDiscovery\BufferHelper;
    use \OmadaDiscovery\DebugHelper;

    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
    }

    public function Destroy(): void
    {
        //Never delete this line!
        parent::Destroy();
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
    }

    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() == IS_CREATING) {
            return json_encode($Form);
        }
        $Devices = $this->DiscoverDevices();
        if ((count($Devices) == 0) && IPS_GetOption('NATSupport')) {
            $Form['actions'][1]['visible'] = true;
            $this->SendDebug('FORM', json_encode($Form), 0);
            $this->SendDebug('FORM', json_last_error_msg(), 0);
            return json_encode($Form);
        }
        return json_encode($Form);
        $IPSDevices = $this->GetIPSInstances();

        $Values = [];

        foreach ($Devices as $IPAddress => $Device) {
            $AddValue = [
                'IPAddress'  => $IPAddress,
                'servername' => $Device['ENAME'],
                'name'       => 'Logitech Media Server (' . $Device['ENAME'] . ')',
                'version'    => $Device['VERS'],
                'instanceID' => 0
            ];
            $InstanceID = array_search($IPAddress, $IPSDevices);
            if ($InstanceID === false) {
                $InstanceID = array_search(strtolower($Device['Host']), $IPSDevices);
                if ($InstanceID !== false) {
                    $AddValue['IPAddress'] = $Device['Host'];
                }
            }
            if ($InstanceID !== false) {
                unset($IPSDevices[$InstanceID]);
                $AddValue['name'] = IPS_GetLocation($InstanceID);
                $AddValue['instanceID'] = $InstanceID;
            }

            $AddValue['create'] = [
                [
                    'moduleID'      => '{35028918-3F9C-4524-9FB4-DBAF429C6E18}',
                    'configuration' => new stdClass()
                ],
                [
                    'moduleID'      => '{96A9AB3A-2538-42C5-A130-FC34205A706A}',
                    'configuration' => [
                        'Webport' => (int) $Device['JSON']
                    ]
                ],
                [
                    'moduleID'      => '{3CFF0FD9-E306-41DB-9B5A-9D06D38576C3}',
                    'configuration' => [
                        'Host' => $AddValue['IPAddress'],
                        'Port' => 9090
                    ]
                ]
            ];
            $Values[] = $AddValue;
        }

        foreach ($IPSDevices as $InstanceID => $IPAddress) {
            $Values[] = [
                'IPAddress'  => $IPAddress,
                'version'    => '',
                'servername' => '',
                'name'       => IPS_GetLocation($InstanceID),
                'instanceID' => $InstanceID
            ];
        }
        $Form['actions'][0]['values'] = $Values;
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);
    }

    private function DiscoverDevices(): array
    {
        $this->SendDebug('Discover', $this->Translate('Background discovery of Omada Controller'), 0);
        list($publicKey, $privateKey, $pkGenerate) = $this->CreateNewKeys();
        $socket = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if (!$socket) {
            $this->SendDebug('Discover', $this->Translate('Error on create socket'), 0);
            return [];
        }
        socket_set_option($socket, SOL_SOCKET, SO_BROADCAST, 1);
        socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1);
        socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => 1, 'usec' => 100000]);
        socket_bind($socket, '0.0.0.0', 0);
        $message = json_encode(
            [
                'params' => [
                    'apiProtocol'    => '1.7.0',
                    'key'            => $publicKey,
                    'supportGateway' => 0,
                    'version'        => 1
                ],
                'request_type' => 2
            ],
            JSON_UNESCAPED_SLASHES
        );
        $message = pack('N', strlen($message)) . $message;
        $this->SendDebug('Search', $message, 0);
        if (@socket_sendto($socket, $message, strlen($message), 0, '255.255.255.255', 27001) === false) {
            return [];
        }
        usleep(100000);
        $i = 50;
        $buf = '';
        $IPAddress = '';
        $Port = 0;
        $DeviceData = [];
        while ($i) {
            $ret = @socket_recvfrom($socket, $buf, 2048, 0, $IPAddress, $Port);
            if ($ret === false) {
                break;
            }
            if ($ret === 0) {
                $i--;
                continue;
            }
            $this->SendDebug('Receive', $buf, 0);
            $Data = json_decode(substr($buf, 4), true);
            $this->SendDebug('Receive Data', $Data, 0);

            /*             openssl_private_decrypt(base64_decode($Data['load']), $load, $privateKey);
                        $this->SendDebug('Receive load', $load, 0);
                        openssl_private_decrypt(base64_decode($Data['key']), $key, $privateKey);
                        $this->SendDebug('Receive key', $key, 0); */

            $this->SendDebug('Receive Dataload', base64_decode($Data['load']), 0);
            $this->SendDebug('Receive Datakey', base64_decode($Data['key']), 0);
            //openssl_open(base64_decode($Data['load']), $open, base64_decode($Data['key']), $privateKey, 'seed');
            //$this->SendDebug('open', $open, 0);
            //$shared_secret = openssl_dh_compute_key(base64_decode($Data['key']), $pkGenerate);
            //$this->SendDebug('shared_secret', $shared_secret, 0);
            /*

            openssl_public_decrypt(base64_decode($Data['load']), $load, $publicKey);
            $this->SendDebug('Receive load', $load, 0);
            openssl_public_decrypt(base64_decode($Data['key']), $key, $publicKey);
            $this->SendDebug('Receive key', $key, 0);
             */
            //openssl_decrypt(base64_decode($Data['load']),''
            /*
            $Serach = ['UUID', 'ENAME', 'VERS', 'JSON'];
            foreach ($Serach as $Key) {
                $start = strpos($buf, $Key);
                if ($start !== false) {
                    $DeviceData[$IPAddress][$Key] = substr($buf, $start + strlen($Key) + 1, ord($buf[$start + strlen($Key)]));
                }
            }
            $DeviceData[$IPAddress]['Host'] = gethostbyaddr($IPAddress);
             */
        }
        socket_close($socket);
        //$this->SendDebug('Found', $DeviceData, 0);
        return $DeviceData;
    }
    private function CreateNewKeys(): array
    {
        $this->SendDebug('CreateNewKeyPair', 'start', 0);
        $basedir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $this->InstanceID;
        $configfile = $basedir . '.cnf';
        $newLine = "\r\n";
        $strCONFIG = 'default_md = sha256' . $newLine;
        $strCONFIG .= 'default_days = 3650' . $newLine;
        $strCONFIG .= $newLine;
        $strCONFIG .= '[ req ]' . $newLine;
        $strCONFIG .= 'default_bits = 2048' . $newLine;
        $strCONFIG .= 'distinguished_name = req_DN' . $newLine;
        $strCONFIG .= 'string_mask = nombstr' . $newLine;
        $strCONFIG .= 'prompt = no' . $newLine;
        $strCONFIG .= $newLine;
        /*         $strCONFIG .= '[ req_DN ]' . $newLine;
                $strCONFIG .= '0.organizationName = "' . $this->ClientName . '"' . $newLine;
                $strCONFIG .= 'commonName = "' . $this->ClientName . '"' . $newLine;
                $strCONFIG .= $newLine;
         */
        $fp = fopen($configfile, 'w');
        fwrite($fp, $strCONFIG);
        fclose($fp);
        $configKey = [
            'config'           => $configfile,
            'digest_alg'       => OPENSSL_ALGO_SHA512, //'sha512',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        $pkGenerate = openssl_pkey_new($configKey);
        $pkGeneratePublic = openssl_pkey_get_details($pkGenerate)['key'];
        $this->SendDebug('deails ', openssl_pkey_get_details($pkGenerate), 0);
        $this->SendDebug('public ', $pkGeneratePublic, 0);
        openssl_pkey_export($pkGenerate, $pkGeneratePrivate);
        $this->SendDebug('private ', $pkGeneratePrivate, 0);
        unlink($configfile);
        return [$pkGeneratePublic, $pkGeneratePrivate, $pkGenerate];
    }
}