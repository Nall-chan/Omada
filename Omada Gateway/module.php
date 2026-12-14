<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

use Omada\Device\DeviceConfig;
use Omada\Device\DeviceData;
use Omada\Device\Property;
use Omada\Device\Variables;
use Omada\Flow;
use Omada\HTTP;

/**
 * Geräte-Instanz für ein Omada Gateway (Router).
 * Allgemeine Werte (Zustand, Auslastung, Laufzeit, Firmware, IP) aus dem Polling der Omada IO,
 * nach jedem Polling zusätzlich der Zustand der WAN-Ports (GET gateways/{mac}/wan-status), die Temperatur (GET gateways/{mac}),
 * die Auslastung der WAN-Ports (ISP-Last) und Geschwindigkeit/Gerät je Port (GET gateways/{mac}/port-details) für die Kachel.
 *
 * Umsetzung nach der Open-API-Doku 6.4, geprüft an Testdaten eines ER8411 (Forum, 2026-12-13); kein Gateway in der Test-Site.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.90
 *
 * @property array $PortList Portliste mit Art WAN/LAN (gateways/{mac}/ports), gelesen mit der Gerätekonfiguration
 * @property array $PortState Ports für die Kachel (DeviceData::GatewayPortList)
 */
class OmadaGateway extends \Omada\OmadaDevice
{
    use \Omada\Tile;

    /** Texte des Kachel-Skripts (libs/tile/gateway.js). */
    private const TileTexts = ['WAN', 'LAN', 'USB', 'Port %d', 'Type', 'Port active', 'Port inactive', 'Off', 'Link', 'Connected', 'No link', 'Speed', 'half duplex', 'Device', 'Description', 'Internet', 'Online', 'Offline', 'IP address', 'Download', 'Upload', 'PoE on', 'Reboot the gateway? The internet connection is interrupted.', 'Reboot', 'Firmware update available: %s', 'Update firmware', 'Update the firmware to %s? The device restarts and is unavailable for a few minutes.', 'No port data yet', 'WAN online', 'Ports up', 'CPU', 'Memory'];

    /** Port-Variablen des Gateways: nur Link der LAN-Ports (WAN-Ports haben eigene Variablen). */
    private const PortOptions = [Property::PortLink => [Variables::PortLink]];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyBoolean(Property::PortLink, false);
        $this->RegisterTimer(DeviceConfig::WanTimer, 0, 'OMADA_UpdateWanStatus($_IPS["TARGET"]);');
        $this->PortList = [];
        $this->PortState = [];
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->PortList = [];
        $this->PortState = [];
        //Never delete this line!
        parent::ApplyChanges();
        $this->SetTimerInterval(DeviceConfig::WanTimer, 0);
        $this->RemoveDisabledPortVariables(self::PortOptions);
        $this->RegisterTile();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->ProcessTileAction($Ident, $Value)) {
            return;
        }
        parent::RequestAction($Ident, $Value);
    }

    /**
     * Liest den Zustand der WAN-Ports und der Ports für die Kachel.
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
        $Wan = $Result['data'] ?? $Result;
        $this->WriteValues(DeviceData::WanValues($Wan));
        // Temperatur, Port-Konfiguration und ISP-Last (optionale Zusatzabfragen: Fehler nur im Debug)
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
        $this->UpdatePorts($Wan, is_array($Info[Flow::Result] ?? null) ? $Info[Flow::Result] : [], is_array($Load[Flow::Result] ?? null) ? $Load[Flow::Result] : []);
        $this->PushTile();
        return true;
    }

    /**
     * Öffentliche IP aus der Geräteliste und WAN-Abfrage kurz nach dem Polling.
     */
    protected function DeviceUpdated(array $Device): void
    {
        $this->WriteValues(DeviceData::GatewayValues($Device));
        $this->SetTimerInterval(DeviceConfig::WanTimer, DeviceConfig::WanDelay);
        $this->PushTile();
    }

    /**
     * Portliste (WAN/LAN) mit der Gerätekonfiguration lesen (optionale Zusatzabfrage).
     */
    protected function ConfigUpdated(): bool
    {
        $this->LoadPortList();
        return true;
    }

    /**
     * Kachel neu zeichnen.
     */
    protected function RefreshTile(): void
    {
        $this->PushTile();
    }

    /**
     * Daten der Kachel: Kennzahlen und je Port Art, Link, Geschwindigkeit, Gerät und bei WAN die Verbindung.
     */
    protected function GetTileData(): array
    {
        return [
            'status'   => $this->TileVariable(Variables::Status),
            'cpu'      => $this->TileVariable(Variables::CpuUtil),
            'mem'      => $this->TileVariable(Variables::MemUtil),
            'temp'     => $this->TileVariable(Variables::Temperature),
            'health'   => $this->TileVariable(Variables::Health),
            'firmware' => $this->TileFirmware(),
            'ports'    => is_array($this->PortState) ? $this->PortState : []
        ];
    }

    /**
     * Texte des Kachel-Skripts.
     */
    protected function GetTileTextKeys(): array
    {
        return self::TileTexts;
    }

    /**
     * Kachel-Skript des Gateways.
     */
    protected function GetTileScriptFile(): string
    {
        return dirname(__DIR__) . '/libs/tile/gateway.js';
    }

    /**
     * Endpunkte für Testdaten (Grundlage für weitere Variablen und die Kachel).
     */
    protected function TestDataRequests(): array
    {
        return array_merge(parent::TestDataRequests(), [
            'gateway'     => [DeviceConfig::GatewayInfo, ''],
            'wanStatus'   => [DeviceConfig::GatewayWanStatus, ''],
            'ports'       => [DeviceConfig::GatewayPorts, ''],
            'portDetails' => [DeviceConfig::GatewayPortDetails, ''],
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

    /**
     * Liest die Portliste (Art WAN/LAN, Bauform). Optionale Zusatzabfrage: Fehler nur im Debug.
     */
    private function LoadPortList(): void
    {
        $Ports = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayPorts, $this->Mac()));
        if (isset($Ports[Flow::Result]) && is_array($Ports[Flow::Result])) {
            $this->PortList = $Ports[Flow::Result]['data'] ?? $Ports[Flow::Result];
        } else {
            $this->SendDebug('Ports', $Ports[Flow::Error] ?? 'no data', 0);
        }
    }

    /**
     * Ports für Kachel und Link-Variablen aus Portliste, Port-Details und den Daten der WAN-Abfrage.
     * Optionale Zusatzabfrage: Fehler nur im Debug, die Kachel behält dann den letzten Stand.
     */
    private function UpdatePorts(array $Wan, array $Info, array $Load): void
    {
        if (count($this->PortList) === 0) {
            $this->LoadPortList();
            if (count($this->PortList) === 0) {
                return;
            }
        }
        $Details = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayPortDetails, $this->Mac()));
        if (!isset($Details[Flow::Result]) || !is_array($Details[Flow::Result])) {
            $this->SendDebug('Port details', $Details[Flow::Error] ?? 'no data', 0);
            return;
        }
        $this->PortState = DeviceData::GatewayPortList($this->PortList, $Details[Flow::Result], $Info, $Wan, $Load, $this->Mac());
        if ($this->ReadPropertyBoolean(Property::PortLink)) {
            $this->WriteValues(DeviceData::GatewayPortValues($this->PortState));
        }
    }
}
