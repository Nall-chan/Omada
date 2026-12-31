<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

use Omada\Device\DeviceConfig;
use Omada\Device\DeviceData;
use Omada\Device\Property;
use Omada\Device\SwitchConfig;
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
 * @property array $ControllerPorts Ports zum Omada Controller laut Topologie (geschützt)
 */
class OmadaGateway extends \Omada\OmadaDevice
{
    use \Omada\Tile;
    use \Omada\PortNaming;

    /** Texte des Kachel-Skripts (libs/tile/gateway.js). */
    private const TileTexts = ['WAN', 'LAN', 'USB', 'Combo', 'LAG', 'Ports %s', 'Static', 'PoE', 'Port %d', 'Type', 'Port active', 'Port inactive', 'Off', 'On', 'Link', 'Connected', 'No link', 'Unknown', 'Link state not available', 'Speed', 'half duplex', 'Device', 'Description', 'Internet', 'Online', 'Offline', 'IP address', 'Download', 'Upload', 'PoE on', 'PoE off', 'Reboot the gateway? The internet connection is interrupted.', 'Reboot', 'Firmware update available: %s', 'Update firmware', 'Update the firmware to %s? The device restarts and is unavailable for a few minutes.', 'No port data yet', 'WAN online', 'Ports up', 'CPU', 'Memory', 'Disable port', 'Enable port', 'Disable port %d (%s)? Connected devices lose their connection.', 'Enable port %d (%s)?', 'Switch PoE off', 'Switch PoE on', 'Switch PoE off at port %d (%s)?', 'Switch PoE on at port %d (%s)?', 'Restart PoE', 'Restart PoE at port %d (%s)? The connected device is switched off briefly.', 'Protected: connection to the controller or entered as protected port', 'Active WAN port: disconnect the internet connection instead', 'Disconnect', 'Connect', 'Disconnect the internet connection at port %d (%s)?', 'Connect the internet connection at port %d (%s)?'];

    /** Port-Variablen des Gateways: Option => Vorlagen (Link nur LAN, Internetverbindung nur WAN). */
    private const PortOptions = [
        Property::PortLink           => [Variables::PortLink],
        Property::PortSpeed          => [Variables::PortSpeed],
        Property::PortSwitch         => [Variables::PortEnable],
        Property::PortPoeSwitch      => [Variables::PortPoeEnable],
        Property::PortInternetSwitch => [Variables::PortInternet]
    ];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        foreach (array_keys(self::PortOptions) as $Option) {
            $this->RegisterPropertyBoolean($Option, false);
        }
        $this->RegisterPropertyString(Property::ProtectedPorts, '');
        $this->RegisterNameOptions();
        $this->RegisterTimer(DeviceConfig::WanTimer, 0, 'OMADA_UpdateWanStatus($_IPS["TARGET"]);');
        $this->PortList = [];
        $this->PortState = [];
        $this->ControllerPorts = [];
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->PortList = [];
        $this->PortState = [];
        $this->ControllerPorts = [];
        //Never delete this line!
        parent::ApplyChanges();
        $this->SetTimerInterval(DeviceConfig::WanTimer, 0);
        $this->RemoveDisabledPortVariables(self::PortOptions);
        $this->RegisterTile();
    }

    /**
     * Interne Funktion des SDK.
     */
    public function GetConfigurationForm(): string
    {
        return $this->FormWithNamePreview(__DIR__ . '/form.json');
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->ProcessTileAction($Ident, $Value) || $this->ProcessNamePreview($Ident, $Value)) {
            return;
        }
        if ($Ident === \Omada\Tile\Action::PoeRecovery) {
            $this->RecoverPoe((int) $Value);
            return;
        }
        foreach ([Variables::PortEnable => 'SetPortEnabled', Variables::PortPoeEnable => 'SetPortPoe', Variables::PortInternet => 'SetWanConnection'] as $Template => $Function) {
            if (preg_match('/^' . str_replace('%d', '(\d+)', $Template) . '$/', $Ident, $Match)) {
                $this->$Function((int) $Match[1], (bool) $Value);
                return;
            }
        }
        parent::RequestAction($Ident, $Value);
    }

    /**
     * Schaltet einen Port ein oder aus (PATCH gateways/{mac}/ports/{port}/config mit status).
     * Geschützte Ports (Controller, Eigenschaft) und WAN-Ports mit Link lassen sich nicht ausschalten.
     * Nicht an einem Gateway geprüft: Annahme, dass der Controller nur die gesendeten Werte ändert.
     */
    public function SetPortEnabled(int $Port, bool $Enable): bool
    {
        if (!$this->CheckConfiguration()) {
            return false;
        }
        $Entry = $this->PortEntry($Port);
        if ($Entry === null) {
            return false;
        }
        if (!is_bool($Entry['enable'] ?? null)) {
            echo sprintf($this->Translate('Port %d cannot be switched.'), $Port) . PHP_EOL;
            return false;
        }
        if (!$Enable && in_array($Port, $this->ProtectedPorts(), true)) {
            echo sprintf($this->Translate('Port %d is protected and cannot be disabled.'), $Port) . PHP_EOL;
            return false;
        }
        if (!$Enable && ($Entry['kind'] === 'wan') && $Entry['link']) {
            echo sprintf($this->Translate('Port %d is an active WAN port. Disconnect its internet connection instead.'), $Port) . PHP_EOL;
            return false;
        }
        if (!$this->PatchPort($Port, ['status' => $Enable ? 1 : 0])) {
            return false;
        }
        $this->UpdatePortEntry($Port, ['enable' => $Enable], Variables::PortEnable, $Enable);
        return true;
    }

    /**
     * Schaltet PoE an einem Port (PATCH gateways/{mac}/ports/{port}/config mit poeMode 0/1).
     */
    public function SetPortPoe(int $Port, bool $Enable): bool
    {
        if (!$this->CheckConfiguration()) {
            return false;
        }
        $Entry = $this->PortEntry($Port);
        if ($Entry === null) {
            return false;
        }
        if (!($Entry['poePort'] ?? false)) {
            echo sprintf($this->Translate('Port %d does not support PoE.'), $Port) . PHP_EOL;
            return false;
        }
        if (!$this->PatchPort($Port, ['poeMode' => $Enable ? 1 : 0])) {
            return false;
        }
        $this->UpdatePortEntry($Port, ['poe' => $Enable], Variables::PortPoeEnable, $Enable);
        return true;
    }

    /**
     * Startet die PoE-Versorgung eines Ports neu (POST gateways/{mac}/ports/{port}/restart). Geschützte Ports sind ausgenommen.
     */
    public function RecoverPoe(int $Port): bool
    {
        if (!$this->CheckConfiguration()) {
            return false;
        }
        $Entry = $this->PortEntry($Port);
        if ($Entry === null) {
            return false;
        }
        if (!($Entry['poePort'] ?? false)) {
            echo sprintf($this->Translate('Port %d does not support PoE.'), $Port) . PHP_EOL;
            return false;
        }
        if (in_array($Port, $this->ProtectedPorts(), true)) {
            echo sprintf($this->Translate('Port %d is protected.'), $Port) . PHP_EOL;
            return false;
        }
        return $this->RequestToIO(HTTP::POST, $this->SitePath() . sprintf(DeviceConfig::GatewayPoeRestart, $this->Mac(), $Port)) !== false;
    }

    /**
     * Stellt die Internetverbindung eines WAN-Ports her oder trennt sie (POST gateways/{mac}/internet-state).
     * Geschützte Ports lassen sich nicht trennen.
     */
    public function SetWanConnection(int $Port, bool $Connect): bool
    {
        if (!$this->CheckConfiguration()) {
            return false;
        }
        $Entry = $this->PortEntry($Port);
        if ($Entry === null) {
            return false;
        }
        if ($Entry['kind'] !== 'wan') {
            echo sprintf($this->Translate('Port %d is not a WAN port.'), $Port) . PHP_EOL;
            return false;
        }
        if (!$Connect && in_array($Port, $this->ProtectedPorts(), true)) {
            echo sprintf($this->Translate('Port %d is protected and cannot be disabled.'), $Port) . PHP_EOL;
            return false;
        }
        $Body = ['portId' => $Port, 'operation' => $Connect ? 1 : 0];
        if ($this->RequestToIO(HTTP::POST, $this->SitePath() . sprintf(DeviceConfig::GatewayInternetState, $this->Mac()), $Body) === false) {
            return false;
        }
        $this->UpdatePortEntry($Port, ['internet' => $Connect], Variables::PortInternet, $Connect);
        return true;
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
        // Schalter nur mit Statusvariable (vEnable, vPoe, vInternet; null ohne Variable), die Kachel führt deren Aktion aus
        $Protected = $this->ProtectedPorts();
        $Ports = [];
        foreach (is_array($this->PortState) ? $this->PortState : [] as $Port) {
            $Number = (int) $Port['port'];
            $Port['protected'] = in_array($Number, $Protected, true);
            $Port['vEnable'] = $this->TileVariable(sprintf(Variables::PortEnable, $Number));
            $Port['vPoe'] = $this->TileVariable(sprintf(Variables::PortPoeEnable, $Number));
            $Port['vInternet'] = $this->TileVariable(sprintf(Variables::PortInternet, $Number));
            $Ports[] = $Port;
        }
        return [
            'status'   => $this->TileVariable(Variables::Status),
            'cpu'      => $this->TileVariable(Variables::CpuUtil),
            'mem'      => $this->TileVariable(Variables::MemUtil),
            'temp'     => $this->TileVariable(Variables::Temperature),
            'health'   => $this->TileVariable(Variables::Health),
            'firmware' => $this->TileFirmware(),
            'ports'    => $Ports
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
     * Gemeinsame Port-Anzeige von Switch und Gateway.
     */
    protected function GetTileSharedScript(): string
    {
        return file_get_contents(dirname(__DIR__) . '/libs/tile/ports.js');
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
     * Portname aus der Portliste; null, solange sie noch nicht gelesen wurde.
     */
    protected function PortName(int $Port): ?string
    {
        $State = is_array($this->PortState) ? $this->PortState : [];
        if (count($State) === 0) {
            return null;
        }
        foreach ($State as $Entry) {
            if ((int) $Entry['port'] === $Port) {
                return trim((string) ($Entry['name'] ?? ''));
            }
        }
        return '';
    }

    /**
     * Geschützte Ports: Controller-Port aus der Topologie und Eigenschaft „Geschützte Ports“.
     *
     * @return int[]
     */
    private function ProtectedPorts(): array
    {
        return array_values(array_unique(array_merge($this->ControllerPorts, DeviceData::ParsePorts($this->ReadPropertyString(Property::ProtectedPorts)))));
    }

    /**
     * Eintrag eines Ports aus dem Puffer; meldet einen Fehler, wenn der Port fehlt.
     */
    private function PortEntry(int $Port): ?array
    {
        foreach (is_array($this->PortState) ? $this->PortState : [] as $Entry) {
            if ((int) $Entry['port'] === $Port) {
                return $Entry;
            }
        }
        echo sprintf($this->Translate('Port %d does not exist.'), $Port) . PHP_EOL;
        return null;
    }

    /**
     * Ändert Werte der Port-Konfiguration (PATCH, nur die übergebenen Werte).
     */
    private function PatchPort(int $Port, array $Body): bool
    {
        return $this->RequestToIO(HTTP::PATCH, $this->SitePath() . sprintf(DeviceConfig::GatewayPortConfig, $this->Mac(), $Port), $Body) !== false;
    }

    /**
     * Übernimmt einen geschalteten Wert sofort in Puffer, Variable (falls vorhanden) und Kachel.
     */
    private function UpdatePortEntry(int $Port, array $Values, string $Template, bool $Value): void
    {
        $State = is_array($this->PortState) ? $this->PortState : [];
        foreach ($State as $Index => $Entry) {
            if ((int) $Entry['port'] === $Port) {
                $State[$Index] = array_merge($Entry, $Values);
            }
        }
        $this->PortState = $State;
        $Ident = sprintf($Template, $Port);
        if ($this->FindIDForIdent($Ident)) {
            $this->SetValue($Ident, $Value);
        }
        $this->PushTile();
    }

    /**
     * Zustand der Port-Optionen: Eigenschaft => gewählt.
     */
    private function PortOptionStates(): array
    {
        $States = [];
        foreach (array_keys(self::PortOptions) as $Option) {
            $States[$Option] = $this->ReadPropertyBoolean($Option);
        }
        return $States;
    }

    /**
     * Liest die Portliste (Art WAN/LAN, Bauform) und den Port zum Controller aus der Topologie.
     * Optionale Zusatzabfragen: Fehler nur im Debug.
     */
    private function LoadPortList(): void
    {
        $Ports = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayPorts, $this->Mac()));
        if (isset($Ports[Flow::Result]) && is_array($Ports[Flow::Result])) {
            $this->PortList = $Ports[Flow::Result]['data'] ?? $Ports[Flow::Result];
        } else {
            $this->SendDebug('Ports', $Ports[Flow::Error] ?? 'no data', 0);
        }
        $Topology = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . SwitchConfig::TopologyPath, null, 'v2');
        if (isset($Topology[Flow::Result]) && is_array($Topology[Flow::Result])) {
            $this->ControllerPorts = DeviceData::ControllerPorts($Topology[Flow::Result], $this->Mac());
        } else {
            $this->SendDebug('Topology', $Topology[Flow::Error] ?? 'no data', 0);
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
        // Ältere Gateway-Firmware kennt port-details nicht (-1600): dann Link der LAN-Ports unbekannt, WAN aus wan-status.
        $Details = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::GatewayPortDetails, $this->Mac()));
        if (!isset($Details[Flow::Result]) || !is_array($Details[Flow::Result])) {
            $this->SendDebug('Port details', $Details[Flow::Error] ?? 'no data', 0);
        }
        $this->PortState = DeviceData::GatewayPortList($this->PortList, is_array($Details[Flow::Result] ?? null) ? $Details[Flow::Result] : null, $Info, $Wan, $Load, $this->Mac());
        $this->WriteValues(DeviceData::GatewayPortValues($this->PortState, $this->PortOptionStates()));
    }
}
