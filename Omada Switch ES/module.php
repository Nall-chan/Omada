<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

class OmadaSwitchES extends \Omada\OmadaDevice
{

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
        $Url = 'sites/' . $this->ReadPropertyString(\Omada\Device\Property::SiteId) . '/switches/es/' . $this->ReadPropertyString(\Omada\Device\Property::MAC);
        $this->SendDebug('GetInfo Get', $Url, 0);
        $Data = json_encode(['DataID' => \Omada\GUID::SendToIO, 'Version' => 1, 'URI' => $Url, 'Method' => \Omada\HTTP::GET, 'Data' => []]);
        $this->SendDebug('SendDataToParent', $Data, 0);
        $Response = $this->SendDataToParent($Data);
        $this->SendDebug('GetInfo Result', $Response, 0);
        if ($Response !== false) {
            $Response = unserialize($Response);
            $this->SendDebug('GetInfo Data', json_encode($Response), 0);
            return $Response;
        }
        return false;
    }
}