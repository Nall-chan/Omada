<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/OmadaDevice.php';

use Omada\Device\DeviceData;
use Omada\Device\Variables;

/**
 * Geräte-Instanz für einen Omada Access Point.
 * Werte (Zustand, Auslastung, Raten, Funkbänder, Clients) aus dem Polling der Omada IO,
 * LED aus der Gerätekonfiguration. Kachel mit Bändern, Bedienung und den Clients des Access Points.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 *
 * @property array $ApClients WLAN-Clients dieses Access Points (DeviceData::ApClients)
 */
class OmadaAP extends \Omada\OmadaDevice
{
    use \Omada\Tile;

    /** Texte des Kachel-Skripts (libs/tile/ap.js). */
    private const TileTexts = ['Clients', 'CPU', 'Memory', 'Upload', 'Download', 'Utilization', 'LED', 'Off', 'On', 'Site setting', 'Locate', 'Reboot', 'Reboot the access point?', 'No clients', 'Guest', 'No data yet', 'Firmware update available: %s', 'Update firmware', 'Update the firmware to %s? The device restarts and is unavailable for a few minutes.'];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->ApClients = [];
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        $this->ApClients = [];
        //Never delete this line!
        parent::ApplyChanges();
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
     * Fragt alle Daten sofort ab (Button „Jetzt abfragen“), statt auf die nächste Abfrage zu warten.
     */
    public function Update(): bool
    {
        return $this->ReadNow();
    }

    /**
     * Daten der Kachel.
     */
    protected function GetTileData(): array
    {
        $Bands = [];
        foreach ($this->Bands as $Band) {
            $Bands[] = [
                'name'    => DeviceData::BandName($Band),
                'util'    => $this->OwnValue(sprintf(Variables::RadioUtil, $Band)),
                'clients' => $this->OwnValue(sprintf(Variables::RadioClients, $Band))
            ];
        }
        return [
            'status'   => $this->TileVariable(Variables::Status),
            'cpu'      => $this->TileVariable(Variables::CpuUtil),
            'mem'      => $this->TileVariable(Variables::MemUtil),
            'clients'  => $this->TileVariable(Variables::Clients),
            'upload'   => $this->OwnValue(Variables::UploadRate),
            'download' => $this->OwnValue(Variables::DownloadRate),
            'led'      => $this->TileVariable(Variables::Led),
            'locate'   => $this->TileVariable(Variables::Locate),
            'firmware' => $this->TileFirmware(),
            'bands'    => $Bands,
            'list'     => $this->ApClients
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
     * Kachel-Skript der Access Points.
     */
    protected function GetTileScriptFile(): string
    {
        return dirname(__DIR__) . '/libs/tile/ap.js';
    }

    /**
     * Neue Werte aus der Geräteliste: Kachel neu zeichnen.
     */
    protected function DeviceUpdated(array $Device): void
    {
        $this->PushTile();
    }

    /**
     * Clients dieses Access Points für die Kachel merken.
     */
    protected function ClientsUpdated(array $Clients): void
    {
        $this->ApClients = DeviceData::ApClients($Clients, $this->Mac());
        $this->PushTile();
    }

    /**
     * Kachel neu zeichnen.
     */
    protected function RefreshTile(): void
    {
        $this->PushTile();
    }
}
