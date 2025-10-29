<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

/**
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 */
class OmadaConfigurator extends IPSModuleStrict
{
    use \OmadaConfigurator\BufferHelper;
    use \OmadaConfigurator\DebugHelper;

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

        if (!$this->HasActiveParent() || (IPS_GetInstance($this->InstanceID)['ConnectionID'] == 0)) {
            $Form['actions'][] = [
                'type'  => 'PopupAlert',
                'popup' => [
                    'items' => [[
                        'type'    => 'Label',
                        'caption' => 'Instance has no active parent.'
                    ]]
                ]
            ];
            $this->SendDebug('FORM', json_encode($Form), 0);
            $this->SendDebug('FORM', json_last_error_msg(), 0);
            return json_encode($Form);
        }

        $Sites = $this->ListSites();
        $Values = [];
        foreach ($Sites as $Site) {
            $Values[] = [
                'id'                  => $Site['siteId'],
                'type'                => 'Site',
                'name'                => $Site['name'],
                //'name'                => ($InstanceID ? IPS_GetName($InstanceID) : $Site['name']),
                'instanceID'            => 0, //($InstanceID ? $InstanceID : 0),
                'address'               => $Site['region'],
                'model'                 => '',
                /*'create'               => [
                    [
                        'moduleID'         => \Cast\Device\GUID,
                        'configuration'    => [
                            \Cast\Device\Property::Open        => true,
                            \Cast\Device\Property::Port        => $Device['port']
                        ]
                    ],
                    [
                        'moduleID'         => \Cast\IO\GUID,
                        'configuration'    => [
                            \Cast\IO\Property::Host        => $Host,
                            \Cast\IO\Property::Port        => $Device['port'],
                            \Cast\IO\Property::UseSSL      => true,
                            \Cast\IO\Property::VerifyHost  => false,
                            \Cast\IO\Property::VerifyPeer  => false,

                        ]
                    ]
                ]*/
            ];

            $Devices = $this->ListSiteDevices($Site['siteId']);
            foreach ($Devices as &$Device) {
                $Device['parent'] = $Site['siteId'];
                $Device['address'] = $Device['mac'];
                $Device['instanceID'] = 0; //($InstanceID ? $InstanceID : 0);
                //$Device['name'] = ($InstanceID ? IPS_GetName($InstanceID) : $Device['name']);
                switch ($Device['type']) {
                    case 'ap':
                        $Device['create'] =
                             [
                                 'moduleID'         => \Omada\GUID::DeviceAP,
                                 'configuration'    => [
                                     \Omada\Device\Property::SiteId        => $Site['siteId'],
                                     \Omada\Device\Property::MAC           => $Device['mac']

                                 ]
                             ];
                        break;
                    case 'switch':
                        $Device['subtype'] ??= '';
                        $Device['create'] =
                             [
                                 'moduleID'         => $Device['subtype'] == 'es' ? \Omada\GUID::DeviceSwitchEs : \Omada\GUID::DeviceSwitch,
                                 'configuration'    => [
                                     \Omada\Device\Property::SiteId        => $Site['siteId'],
                                     \Omada\Device\Property::MAC           => $Device['mac']

                                 ]
                             ];
                        break;
                    case 'gateway':
                        break;
                    default:
                        break;
                }

                /*
                    "mac": "20-23-51-2F-18-52",
                    "name": "EAP Haus",
                    "type": "ap",
                    "model": "EAP653(EU) v1.0",
                    "ip": "192.168.201.161",
                    "status":
                        0: Disconnected
                        1: Connected
                        2: Pending
                        3: Heartbeat Missed
                        4: Isolated
                 */
            }

            $Devices[] = [
                'parent'                  => $Site['siteId'],
                'type'                    => 'Clients',
                'name'                    => 'Clients (' . $Site['name'] . ')',
                //'name'                => ($InstanceID ? IPS_GetName($InstanceID) : $Site['name']),
                'instanceID'            => 0, //($InstanceID ? $InstanceID : 0),
                'address'               => $Site['name'],
                'model'                 => 'Client API',
                'create'                => [
                    'moduleID'         => \Omada\GUID::DeviceClients,
                    'configuration'    => [
                        \Omada\Device\Property::SiteId        => $Site['siteId']
                    ]
                ]
            ];
            $Values = array_merge($Values, $Devices);
            $this->SendDebug('Values', $Values, 0);
            $Form['actions'][0]['values'] = $Values;
            $this->SendDebug('FORM', json_encode($Form), 0);
            $this->SendDebug('FORM', json_last_error_msg(), 0);
        }
        return json_encode($Form);
    }

    private function ListSites(): array
    {
        $Get = [
            'page'         => 1,
            'pageSize'     => 100
        ];
        $Url = 'sites?' . http_build_query($Get);
        $this->SendDebug('ListSites Get', $Url, 0);
        $Data = json_encode(['DataID' => \Omada\GUID::SendToIO, 'URI' => $Url, 'Version' => 1,  'Method' => \Omada\HTTP::GET, 'Data' => []]);
        $this->SendDebug('SendDataToParent', $Data, 0);
        $Response = $this->SendDataToParent($Data);
        $this->SendDebug('ListSites Result', $Response, 0);
        if ($Response !== false) {
            $Response = unserialize($Response);
            $this->SendDebug('ListSites Data', $Response['data'], 0);
            return $Response['data'];
        }
        return [];
    }

    private function ListSiteDevices(string $SiteId): array
    {
        $Get = [
            'page'         => 1,
            'pageSize'     => 100
        ];
        $Url = 'sites/' . $SiteId . '/devices?' . http_build_query($Get);
        $this->SendDebug('ListSiteDevices Get', $Url, 0);
        $Data = json_encode(['DataID' => \Omada\GUID::SendToIO, 'URI' => $Url, 'Version' => 1, 'Method' => \Omada\HTTP::GET, 'Data' => []]);
        $this->SendDebug('SendDataToParent', $Data, 0);
        $Response = $this->SendDataToParent($Data);
        $this->SendDebug('ListSites Result', $Response, 0);
        if ($Response !== false) {
            $Response = unserialize($Response);
            $this->SendDebug('ListSiteDevices Data', $Response['data'], 0);
            return $Response['data'];
        }
        return [];
    }
    /*private function GetIPSInstances(): array
    {
        $InstanceIDList = IPS_GetInstanceListByModuleID(\Omada\GUID::);
        $Devices = [];
        foreach ($InstanceIDList as $InstanceID) {
            $IO = IPS_GetInstance($InstanceID)['ConnectionID'];
            if ($IO > 0) {
                $parentGUID = IPS_GetInstance($IO)['ModuleInfo']['ModuleID'];
                if ($parentGUID == \Cast\IO\GUID) {
                    $Devices[$InstanceID] = strtolower(IPS_GetProperty($IO, \Cast\IO\Property::Host));
                }
            }
        }
        return $Devices;
    }*/
}