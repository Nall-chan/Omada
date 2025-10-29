<?php

declare(strict_types=1);

namespace {
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/BufferHelper.php') . '}');
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/DebugHelper.php') . '}');
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/AttributeArrayHelper.php') . '}');

    require_once dirname(__DIR__) . '/libs/OmadaLib.php';
}

namespace Omada
{
    class OmadaDevice extends \IPSModuleStrict
    {
        use \OmadaDevice\BufferHelper;
        use \OmadaDevice\DebugHelper;
        use \OmadaDevice\AttributeArrayHelper;

        public function Create(): void
        {
            //Never delete this line!
            parent::Create();
            //$this->ConnectParent(GUID::IO);
            $this->RegisterPropertyString(Device\Property::SiteId, '');
            $this->RegisterPropertyString(Device\Property::MAC, '');
            $this->RegisterPropertyInteger(Device\Property::UpdateInterval, 0);
            $this->RegisterTimer(Device\Timer::UpdateInfo, 0, 'OMADA_UpdateInfo($_IPS["TARGET"]);');
        }
    }
}