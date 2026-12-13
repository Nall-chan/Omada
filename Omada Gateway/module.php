<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

use Omada\Device\DeviceConfig;
use Omada\Device\DeviceData;
use Omada\Flow;
use Omada\HTTP;

/**
 * Geräte-Instanz für ein Omada Gateway (Router).
 * Allgemeine Werte (Zustand, Auslastung, Laufzeit, Firmware, IP) aus dem Polling der Omada IO,
 * nach jedem Polling zusätzlich der Zustand der WAN-Ports (GET gateways/{mac}/wan-status), die Temperatur (GET gateways/{mac})
 * und die Auslastung der WAN-Ports (ISP-Last).
 *
 * Umsetzung nach der Open-API-Doku 6.4, geprüft an Testdaten eines ER8411 (Forum, 2026-12-13); kein Gateway in der Test-Site.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.90
 */
class OmadaGateway extends \Omada\OmadaDevice
{
    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterTimer(DeviceConfig::WanTimer, 0, 'OMADA_UpdateWanStatus($_IPS["TARGET"]);');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        $this->SetTimerInterval(DeviceConfig::WanTimer, 0);
    }

    /**
     * Liest den Zustand der WAN-Ports.
     * Wird nach jedem Polling der IO über einen Timer aufgerufen; Fehler werden bei jedem Aufruf gemeldet.
     *
     * @return bool true, wenn der Controller die Daten geliefert hat
     */
    public function UpdateWanStatus(): bool
    {
        $this->SetTimerInterval(DeviceConfig::WanTimer, 0);
        if (!$this->CheckConfiguration()) {
            return false;
        }
        $Result = $this->RequestToIO(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayWanStatus, $this->Mac()));
        if (!is_array($Result)) {
            return false;
        }
        // Laut Doku ist das Ergebnis die Liste der Ports; Seitenformat (data) vorsorglich auch auswerten.
        $this->WriteValues(DeviceData::WanValues($Result['data'] ?? $Result));
        // Temperatur und ISP-Last (optionale Zusatzabfragen: Fehler nur im Debug)
        $Info = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayInfo, $this->Mac()));
        if (isset($Info[Flow::Result]) && is_array($Info[Flow::Result])) {
            $this->WriteValues(DeviceData::GatewayInfoValues($Info[Flow::Result]));
        } else {
            $this->SendDebug('Gateway info', $Info[Flow::Error] ?? 'no data', 0);
        }
        $Load = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . DeviceConfig::GatewayIspLoad, null, 'v2');
        if (isset($Load[Flow::Result]) && is_array($Load[Flow::Result])) {
            $this->WriteValues(DeviceData::IspLoadValues($Load[Flow::Result], $this->Mac()));
        } else {
            $this->SendDebug('ISP load', $Load[Flow::Error] ?? 'no data', 0);
        }
        return true;
    }

    /**
     * Öffentliche IP aus der Geräteliste und WAN-Abfrage kurz nach dem Polling.
     */
    protected function DeviceUpdated(array $Device): void
    {
        $this->WriteValues(DeviceData::GatewayValues($Device));
        $this->SetTimerInterval(DeviceConfig::WanTimer, DeviceConfig::WanDelay);
    }

    /**
     * Endpunkte für Testdaten (Grundlage für weitere Variablen und eine Kachel).
     */
    protected function TestDataRequests(): array
    {
        return array_merge(parent::TestDataRequests(), [
            'gateway'     => [DeviceConfig::GatewayInfo, ''],
            'wanStatus'   => [DeviceConfig::GatewayWanStatus, ''],
            'ports'       => ['gateways/%s/ports', ''],
            'portDetails' => ['gateways/%s/port-details', ''],
            'lanStatus'   => ['gateways/%s/lan-status', ''],
            'wanDetails'  => ['health/gateways/%s/wans/details', ''],
            'overview'    => ['gateways/overview', ''],
            'ispLoad'     => [DeviceConfig::GatewayIspLoad, 'v2'],
            'speedTest'   => ['gateways/%s/speed-test-result', '']
        ]);
    }

    /**
     * Health-Details des Gateways.
     */
    protected function HealthPath(): string
    {
        return DeviceConfig::HealthGateway;
    }

    /**
     * Clients am Gateway werden nicht gezählt (die Client-Liste ordnet Clients nur APs und Switches zu).
     */
    protected function ClientCountValues(array $Clients): array
    {
        return [];
    }

    /**
     * Gateways haben keine allgemeine Konfiguration mit LED (Endpunkt laut Doku abgekündigt).
     */
    protected function GeneralConfigPath(): string
    {
        return '';
    }
}
