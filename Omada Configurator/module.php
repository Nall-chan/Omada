<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaConfigurator {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

use Omada\Api\Protocol;
use Omada\Flow;
use Omada\GUID;
use Omada\HTTP;

/**
 * Konfigurator: listet Sites, Geräte und Clients des Omada Controllers
 * und ordnet vorhandene Instanzen derselben Omada IO zu.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 *
 * @property int $SummaryParent Omada IO, deren Einstellungen für die Zusammenfassung beobachtet werden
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
    /**
     * Einmal-Timer und Ident für das erneute Lesen des Hosts der IO (Zusammenfassung).
     */
    private const SummaryTimer = 'UpdateSummary';

    private const DeviceTypes = ['ap' => 'Access point', 'switch' => 'Switch', 'gateway' => 'Gateway', 'olt' => 'OLT'];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->SummaryParent = 0;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        // Polling-Daten der IO nicht empfangen.
        $this->SetReceiveDataFilter('.*"Type":"__none__".*');
        // Zusammenfassung zeigt den Host der verbundenen Omada IO.
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        if (IPS_GetKernelRunlevel() != KR_READY) {
            return;
        }
        $this->UpdateSummary();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($Ident === self::SummaryTimer) {
            $this->UpdateSummary();
            return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
    {
        // FM_CONNECT trifft schon beim Start ein, die IO ist dann noch nicht lesbar.
        if (($Message !== IPS_KERNELSTARTED) && (IPS_GetKernelRunlevel() != KR_READY)) {
            return;
        }
        switch ($Message) {
            case IPS_KERNELSTARTED:
            case FM_CONNECT:
            case FM_DISCONNECT:
            case IM_CHANGESETTINGS:
            case IM_CHANGESTATUS:
                $this->UpdateSummary();
                break;
        }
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
     * Zeigt den Host der verbundenen Omada IO in der Zusammenfassung und beobachtet deren Einstellungen und Status.
     * Solange die IO noch erstellt wird (z. B. beim Neuladen des Moduls), ist sie nicht lesbar; dann folgt IM_CHANGESTATUS.
     */
    private function UpdateSummary(): void
    {
        $ParentId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if ($this->SummaryParent !== $ParentId) {
            if ($this->SummaryParent > 0) {
                $this->UnregisterMessage($this->SummaryParent, IM_CHANGESETTINGS);
                $this->UnregisterMessage($this->SummaryParent, IM_CHANGESTATUS);
            }
            if ($ParentId > 0) {
                $this->RegisterMessage($ParentId, IM_CHANGESETTINGS);
                $this->RegisterMessage($ParentId, IM_CHANGESTATUS);
            }
            $this->SummaryParent = $ParentId;
        }
        if ($ParentId === 0) {
            $this->SetSummary('');
            return;
        }
        if (IPS_GetInstance($ParentId)['InstanceStatus'] === IS_CREATING) {
            return;
        }
        // Beim Neuladen des Moduls ist die IO kurzzeitig nicht lesbar (auch mit unverändertem Status): später erneut versuchen.
        $Host = @IPS_GetProperty($ParentId, \Omada\IO\Property::Host);
        if (!is_string($Host)) {
            $this->RegisterOnceTimer(self::SummaryTimer, 'IPS_RequestAction($_IPS["TARGET"], "' . self::SummaryTimer . '", true);');
            return;
        }
        $this->SetSummary(Protocol::NormalizeHost($Host));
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
