<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

/**
 * OmadaClients
 *
 * @method void RegisterAttributeArray(string $name, array $Value, int $Size = 0)
 * @method array ReadAttributeArray(string $name)
 * @method void WriteAttributeArray(string $name, mixed $value)
 * @property bool $ShowVariableWarning
 */
class OmadaClients extends \Omada\OmadaDevice
{
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterAttributeArray(\Omada\Clients\Attribute::LockedStateVariables, []);
    }

    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        $this->SetTimerInterval(\Omada\Device\Timer::UpdateInfo, $this->ReadPropertyInteger(\Omada\Device\Property::UpdateInterval) * 1000);
    }

    public function UpdateInfo(): bool
    {
        $this->GetInfo();
        return true;
    }

    public function GetInfo(): array|false
    {
        $Post = [
            'page'         => 1,
            'pageSize'     => 1000,
            'scope'        => 0
        ];
        $Url = 'sites/' . $this->ReadPropertyString(\Omada\Device\Property::SiteId) . '/clients';
        $this->SendDebug('GetInfo Get', $Url, 0);
        $Data = json_encode(['DataID' => \Omada\GUID::SendToIO, 'URI' => $Url, 'Version' => 2,  'Method' => \Omada\HTTP::POST, 'Data' => $Post]);
        $this->SendDebug('SendDataToParent', $Data, 0);
        $Response = $this->SendDataToParent($Data);
        $this->SendDebug('GetInfo Result', $Response, 0);
        if ($Response !== false) {
            $Response = unserialize($Response);
            // prüfen totalRows == 1000 dann noch mal.
            /*
                    "clientStat": {
            "total": 21,
            "wireless": 21,
            "wired": 0,
            "num2g": 13,
            "num5g": 8,
            "num6g": 0,
            "numUser": 21,
            "numGuest": 0,
            "numWirelessUser": 21,
            "numWirelessGuest": 0,
            "num2gUser": 13,
            "num5gUser": 8,
            "num6gUser": 0,
            "num2gGuest": 0,
            "num5gGuest": 0,
            "num6gGuest": 0,
            "poor": 0,
            "fair": 0,
            "noData": 21,
            "good": 0
        }
             */
            $this->SendDebug('GetInfo Result', json_encode($Response), 0);
            return $Response['data'];
        }
        return false;
    }
    public function RequestAction($Ident, $Value)   : void
    {
        switch ($Ident) {
            case 'VariablePanel':
                if ($this->ShowVariableWarning) {
                    $this->UpdateFormField('ErrorPopup', 'visible', true);
                    $this->UpdateFormField('ErrorTitle', 'caption', 'Attention!');
                    $this->UpdateFormField('ErrorText', 'caption', 'Deselecting a variable will delete it immediately.');
                    $this->ShowVariableWarning = false;
                }
                return;
            case 'ChangeVariableEnabled':
                list($VariableIdent, $Enabled) = json_decode($Value, true);
                $LockedStateVariables = $this->ReadAttributeArray(\Omada\Clients\Attribute::LockedStateVariables);
                if ($Enabled) {
                    $Index = array_search($VariableIdent, $LockedStateVariables);
                    if ($Index !== false) {
                        unset($LockedStateVariables[$Index]);
                        $this->WriteAttributeArray(\Omada\Clients\Attribute::LockedStateVariables, $LockedStateVariables);
                    }
                } else {
                    if (!in_array($VariableIdent, $LockedStateVariables)) {
                        $LockedStateVariables[] = $VariableIdent;
                        $this->WriteAttributeArray(\Omada\Clients\Attribute::LockedStateVariables, $LockedStateVariables);
                        $this->UnregisterVariable($VariableIdent);
                    }
                }
                return;
        }
        trigger_error($this->Translate('Invalid Ident'), E_USER_NOTICE);
    }

    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        if ($this->GetStatus() == IS_CREATING) {
            return json_encode($Form);
        }
        $this->ShowVariableWarning = true;
        $Form['actions'][1]['items'][1]['onClick'] = 'IPS_RequestAction($id,"VariablePanel", true);';

        $StateVariables = [];
        $LockedStateVariables = $this->ReadAttributeArray(\Omada\Clients\Attribute::LockedStateVariables);
        $WriteParam = $this->ReadAttributeArray(\Omada\Clients\Attribute::ParamIdentsWrite);
        foreach ($this->ReadAttributeArray(\Omada\Clients\Attribute::ParamIdentsRead) as $Ident => $Name) {
            $VarId = @$this->GetIDForIdent($Ident);
            $StateVariables[] =
            [
                'ident'   => $Ident,
                'type'    => $this->Translate('Value ' . (array_key_exists($Ident, $WriteParam) ? 'Read/Write' : 'Read')),
                'name'    => (IPS_VariableExists($VarId) ? IPS_GetName($VarId) : $Name),
                'enabled' => !in_array($Ident, $LockedStateVariables)
            ];
        }

        foreach ($this->ReadAttributeArray(\Xiaomi\Device\Attribute::ActionIdents) as $Ident => $Name) {
            $VarId = @$this->GetIDForIdent($Ident);
            $StateVariables[] =
            [
                'ident'   => $Ident,
                'type'    => $this->Translate('Action'),
                'name'    => (IPS_VariableExists($VarId) ? IPS_GetName($VarId) : $Name),
                'enabled' => !in_array($Ident, $LockedStateVariables)
            ];
        }

        foreach ($this->ReadAttributeArray(\Xiaomi\Device\Attribute::ActionIdentsWithValues) as $Ident => $Name) {
            $VarId = @$this->GetIDForIdent($Ident);
            $StateVariables[] =
            [
                'ident'   => $Ident,
                'type'    => $this->Translate('Action with value'),
                'name'    => (IPS_VariableExists($VarId) ? IPS_GetName($VarId) : $Name),
                'enabled' => !in_array($Ident, $LockedStateVariables)
            ];
        }
        $Form['actions'][1]['items'][1]['items'][0]['values'] = $StateVariables;
        $this->SendDebug('FORM', json_encode($Form), 0);
        $this->SendDebug('FORM', json_last_error_msg(), 0);
        return json_encode($Form);

    }
}