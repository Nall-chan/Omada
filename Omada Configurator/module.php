<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

use Omada\Flow;
use Omada\GUID;
use Omada\HTTP;

/**
 * Konfigurator: listet Sites, Geräte und Clients des Omada Controllers
 * und ordnet vorhandene Instanzen derselben Omada IO zu.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */
class OmadaConfigurator extends IPSModuleStrict
{
    use \OmadaConfigurator\BufferHelper;
    use \OmadaConfigurator\DebugHelper;
    use \Omada\RequestToIO;

    /**
     * Module der Geräte-Instanzen, deren Instanzen über SiteId + MAC zugeordnet werden.
     */
    private const DeviceModules = [GUID::DeviceAP, GUID::DeviceSwitch, GUID::DeviceSwitchEs, GUID::DeviceGateway];

    /**
     * Anzeigenamen der Gerätetypen aus der Geräteliste.
     */
    private const DeviceTypes = ['ap' => 'Access point', 'switch' => 'Switch', 'gateway' => 'Gateway', 'olt' => 'OLT'];

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        // Polling-Daten der IO nicht empfangen.
        $this->SetReceiveDataFilter('.*"Type":"__none__".*');
    }

    /**
     * Interne Funktion des SDK.
     * Der Konfigurator wertet die Polling-Daten der IO nicht aus.
     */
    public function ReceiveData(string $JSONString): string
    {
        return '';
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() === IS_CREATING) {
            return json_encode($Form);
        }
        $Splitter = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if ($Splitter === 0) {
            $this->ShowError($Form, $this->Translate('The configurator is not connected to an Omada IO.'));
            return json_encode($Form);
        }
        if (!$this->HasActiveParent()) {
            // IO vorhanden, aber nicht aktiv (z. B. frisch von der Discovery angelegt): Hinweis mit Sprung zur IO
            $this->ShowError($Form, $this->Translate("The Omada IO is not active.\r\nPlease enter the credentials there and open the connection."), $Splitter);
            return json_encode($Form);
        }

        $Sites = $this->RequestList('sites?page=1&pageSize=1000', $Form);
        $Existing = $this->GetExistingInstances($Splitter);
        $Values = [];
        foreach ($Sites as $Site) {
            $SiteId = (string) $Site['siteId'];
            $Values[] = $this->BuildRow($Existing, GUID::DeviceSite, $SiteId, '', [
                'id'      => $SiteId,
                'name'    => (string) $Site['name'],
                'type'    => $this->Translate('Site'),
                'model'   => '',
                'address' => (string) ($Site['region'] ?? ''),
                'status'  => ''
            ], [\Omada\Site\Property::SiteId => $SiteId]);

            foreach ($this->RequestList('sites/' . $SiteId . '/devices?page=1&pageSize=1000', $Form) as $Device) {
                $Mac = strtoupper((string) $Device['mac']);
                $ModuleId = $this->ModuleForDevice($Device);
                $Row = [
                    'parent'  => $SiteId,
                    'name'    => (string) ($Device['name'] ?? $Mac),
                    'type'    => $this->Translate(self::DeviceTypes[$Device['type'] ?? ''] ?? ucfirst((string) ($Device['type'] ?? ''))),
                    'model'   => (string) ($Device['model'] ?? ''),
                    'address' => trim(($Device['ip'] ?? '') . ' / ' . $Mac, ' /'),
                    'status'  => $this->Translate(\Omada\Api\Protocol::DeviceStatus[\Omada\Api\Protocol::EffectiveStatus($Device['status'] ?? null, $Device['detailStatus'] ?? null) ?? -1] ?? 'Unknown')
                ];
                if ($ModuleId === '') {
                    // Gerätetyp ohne eigenes Modul (z.B. OLT): nur anzeigen.
                    $Values[] = array_merge($Row, ['instanceID' => 0]);
                    continue;
                }
                $Values[] = $this->BuildRow($Existing, $ModuleId, $SiteId, $Mac, $Row, [
                    \Omada\Device\Property::SiteId => $SiteId,
                    \Omada\Device\Property::MAC    => $Mac
                ]);
            }

            $Values[] = $this->BuildRow($Existing, GUID::DeviceClients, $SiteId, '', [
                'parent'  => $SiteId,
                'name'    => sprintf($this->Translate('Clients (%s)'), $Site['name']),
                'type'    => $this->Translate('Clients'),
                'model'   => '',
                'address' => '',
                'status'  => ''
            ], [\Omada\Device\Property::SiteId => $SiteId]);
        }

        // Instanzen, deren Gerät oder Site der Controller nicht (mehr) kennt.
        foreach ($Existing as $Key => $InstanceId) {
            [, , $Mac] = explode('|', $Key);
            $Values[] = [
                'name'       => IPS_GetName($InstanceId),
                'type'       => IPS_GetInstance($InstanceId)['ModuleInfo']['ModuleName'],
                'model'      => '',
                'address'    => $Mac,
                'status'     => $this->Translate('Not found on the controller'),
                'instanceID' => $InstanceId
            ];
        }
        $Form['actions'][0]['values'] = $Values;
        return json_encode($Form);
    }

    /**
     * Baut eine Zeile des Konfigurators und entfernt eine zugeordnete Instanz aus $Existing.
     *
     * @param array  $Existing      Schlüssel ModulID|SiteId|MAC => InstanzID (wird verändert)
     * @param array  $Row           Anzeigefelder
     * @param array  $Configuration Konfiguration der neu anzulegenden Instanz
     */
    private function BuildRow(array &$Existing, string $ModuleId, string $SiteId, string $Mac, array $Row, array $Configuration): array
    {
        $Key = $this->InstanceKey($ModuleId, $SiteId, $Mac);
        $InstanceId = $Existing[$Key] ?? 0;
        unset($Existing[$Key]);
        if ($InstanceId > 0) {
            $Row['name'] = IPS_GetName($InstanceId);
        }
        $Row['instanceID'] = $InstanceId;
        $Row['create'] = [
            'moduleID'      => $ModuleId,
            'configuration' => $Configuration,
            'name'          => $Row['name']
        ];
        return $Row;
    }

    /**
     * Liest alle Instanzen der Omada-Module am selben Splitter.
     *
     * @return array Schlüssel ModulID|SiteId|MAC => InstanzID
     */
    private function GetExistingInstances(int $Splitter): array
    {
        $Result = [];
        foreach (array_merge(self::DeviceModules, [GUID::DeviceSite, GUID::DeviceClients]) as $ModuleId) {
            foreach (IPS_GetInstanceListByModuleID($ModuleId) as $InstanceId) {
                if (IPS_GetInstance($InstanceId)['ConnectionID'] !== $Splitter) {
                    continue;
                }
                $SiteId = (string) IPS_GetProperty($InstanceId, \Omada\Device\Property::SiteId);
                $Mac = in_array($ModuleId, self::DeviceModules, true) ? strtoupper((string) IPS_GetProperty($InstanceId, \Omada\Device\Property::MAC)) : '';
                $Result[$this->InstanceKey($ModuleId, $SiteId, $Mac)] = $InstanceId;
            }
        }
        return $Result;
    }

    /**
     * Schlüssel zur Zuordnung einer Instanz.
     */
    private function InstanceKey(string $ModuleId, string $SiteId, string $Mac): string
    {
        return $ModuleId . '|' . $SiteId . '|' . $Mac;
    }

    /**
     * Passendes Modul zu einem Gerät der Geräteliste, leer wenn es keins gibt.
     */
    private function ModuleForDevice(array $Device): string
    {
        switch ($Device['type'] ?? '') {
            case 'ap':
                return GUID::DeviceAP;
            case 'switch':
                // Agile Series Switches nutzen eigene Pfade der API.
                return (($Device['subtype'] ?? '') === 'es') ? GUID::DeviceSwitchEs : GUID::DeviceSwitch;
            case 'gateway':
                return GUID::DeviceGateway;
        }
        return '';
    }

    /**
     * Liest eine Liste über die IO. Fehler erscheinen als Hinweis im Formular (keine Ausgabe im Formular erlaubt).
     */
    private function RequestList(string $Path, array &$Form): array
    {
        $Response = $this->RequestToIOSilent(HTTP::GET, $Path);
        if (array_key_exists(Flow::Error, $Response)) {
            $this->SendDebug('Error', $Response[Flow::Error], 0);
            $this->ShowError($Form, $Response[Flow::Error]);
            return [];
        }
        return $Response[Flow::Result]['data'] ?? [];
    }

    /**
     * Ergänzt einen Hinweis-Dialog im Formular (nur einmal).
     *
     * @param int $OpenObjectId Instanz, die ein zusätzlicher Knopf im Dialog öffnet (0 = kein Knopf)
     */
    private function ShowError(array &$Form, string $Message, int $OpenObjectId = 0): void
    {
        foreach ($Form['actions'] as $Action) {
            if (($Action['type'] ?? '') === 'PopupAlert') {
                return;
            }
        }
        $Items = [['type' => 'Label', 'caption' => $Message]];
        if ($OpenObjectId > 0) {
            // Knopf, der die genannte Instanz (Omada IO) öffnet
            $Items[] = ['type' => 'OpenObjectButton', 'caption' => $this->Translate('Open Omada IO'), 'objectID' => $OpenObjectId];
        }
        $Form['actions'][] = [
            'type'  => 'PopupAlert',
            'popup' => ['items' => $Items]
        ];
    }
}
