<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

/**
 * Geräte-Instanz für einen Omada Switch.
 * Werte (Zustand, Auslastung, PoE, Ports, Clients) aus dem Polling der Omada IO,
 * PoE-Schalter je Port aus der Port-Konfiguration.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */
class OmadaSwitch extends \Omada\OmadaSwitchBase
{
    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        return $this->FormWithNamePreview(__DIR__ . '/form.json');
    }

    /**
     * Pfad der Port-Konfiguration.
     */
    protected function InfoPath(): string
    {
        return \Omada\Device\SwitchConfig::InfoPath;
    }

    /**
     * Pfad der allgemeinen Konfiguration (LED).
     */
    protected function GeneralConfigPath(): string
    {
        return \Omada\Device\DeviceConfig::GeneralSwitch;
    }
}
