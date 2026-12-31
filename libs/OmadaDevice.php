<?php

declare(strict_types=1);

namespace {
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/BufferHelper.php') . '}');
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/DebugHelper.php') . '}');
    eval('declare(strict_types=1);namespace OmadaDevice {?>' . file_get_contents(__DIR__ . '/helper/ParentIOHelper.php') . '}');

    require_once dirname(__DIR__) . '/libs/OmadaLib.php';
    require_once dirname(__DIR__) . '/libs/OmadaTile.php';
}

namespace Omada
{
    use Omada\Device\DeviceConfig;
    use Omada\Device\DeviceData;
    use Omada\Device\Property;
    use Omada\Device\Status;
    use Omada\Device\SwitchConfig;
    use Omada\Device\Variables;

    /**
     * Basisklasse der Omada Geräte-Instanzen (Access Point, Switch, Agile Series Switch, Gateway).
     *
     * Die Werte kommen aus dem zentralen Polling der Omada IO (Geräte- und Client-Liste der Site),
     * die Instanz fragt selbst nicht zyklisch ab.
     *
     * @author        Michael Tröger <nall4chan@gmail.com>
     * @copyright     2024-2026 Michael Tröger
     * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
     *
     * @version       0.1
     *
     * @method bool SendDebug(string $Message, mixed $Data, int $Format)
     *
     * @property int $MissingCount Abfragen in Folge, in denen das Gerät fehlte
     * @property array $Bands Funkbänder des Access Points (Ident-Teile)
     * @property bool $ConfigLoaded Gerätekonfiguration (LED, Ports) wurde gelesen
     * @property int $ParentID ID der verbundenen Omada IO (ParentIOHelper)
     */
    class OmadaDevice extends \IPSModuleStrict
    {
        use \Omada\FindIdent;
        use \OmadaDevice\BufferHelper;
        use \OmadaDevice\DebugHelper;
        use \OmadaDevice\InstanceStatus {
            \OmadaDevice\InstanceStatus::MessageSink as IOMessageSink;
            \OmadaDevice\InstanceStatus::RequestAction as IORequestAction;
        }
        use RequestToIO;
        use VariableWriter;

        /**
         * Interne Funktion des SDK.
         */
        public function Create(): void
        {
            //Never delete this line!
            parent::Create();
            $this->RegisterPropertyString(Property::SiteId, '');
            $this->RegisterPropertyString(Property::MAC, '');
            $this->RegisterTimer(DeviceConfig::Timer, 0, 'OMADA_UpdateConfig($_IPS["TARGET"]);');
            $this->MissingCount = 0;
            $this->Bands = [];
            $this->ConfigLoaded = false;
            $this->ParentID = 0;
        }

        /**
         * Interne Funktion des SDK.
         * Nur Daten der eigenen Site von der IO empfangen.
         */
        public function ApplyChanges(): void
        {
            //Never delete this line!
            parent::ApplyChanges();
            $this->MissingCount = 0;
            $this->Bands = [];
            $this->ConfigLoaded = false;
            $this->SetTimerInterval(DeviceConfig::Timer, 0);
            // Verbinden, Trennen und Status der Omada IO beobachten (IOChangeState).
            $this->RegisterMessage($this->InstanceID, FM_CONNECT);
            $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
            $this->RegisterParent();
            $SiteId = $this->ReadPropertyString(Property::SiteId);
            $Mac = $this->Mac();
            $this->SetSummary($Mac);
            if (($SiteId === '') || ($Mac === '')) {
                $this->SetReceiveDataFilter('.*"Type":"__none__".*');
                $this->SetStatus(IS_INACTIVE);
                return;
            }
            $this->SetReceiveDataFilter('.*"' . Flow::SiteId . '":"' . preg_quote($SiteId, '/') . '".*');
            $this->RegisterDefinedVariable(Variables::Locate, null);
            $this->SetStatus(IS_ACTIVE);
        }

        /**
         * Interne Funktion des SDK.
         * Geräte- und Client-Liste der Site aus dem Polling der IO.
         */
        public function ReceiveData(string $JSONString): string
        {
            $Data = json_decode($JSONString, true);
            $List = $Data[Flow::Data] ?? [];
            switch ($Data[Flow::Type] ?? '') {
                case Flow::TypeDevices:
                    $this->UpdateDevice($List);
                    break;
                case Flow::TypeClients:
                    $this->UpdateClients($List);
                    break;
            }
            return '';
        }

        /**
         * Interne Funktion des SDK.
         */
        public function MessageSink(int $TimeStamp, int $SenderID, int $Message, array $Data): void
        {
            $this->IOMessageSink($TimeStamp, $SenderID, $Message, $Data);
        }

        /**
         * Interne Funktion des SDK.
         */
        public function RequestAction(string $Ident, mixed $Value): void
        {
            if ($this->IORequestAction($Ident, $Value)) {
                return;
            }
            switch ($Ident) {
                case Variables::Locate:
                    $this->Locate((bool) $Value);
                    return;
                case Variables::Led:
                    $this->SetLed((int) $Value);
                    return;
                case Tile\Action::Reboot:
                    $this->Reboot();
                    return;
                case Tile\Action::FirmwareUpdate:
                    $this->StartFirmwareUpdate();
                    return;
            }
            echo $this->Translate('Invalid Ident') . PHP_EOL;
        }

        /**
         * Startet das Online-Update auf die neueste Firmware aus der Cloud.
         * Den Fortschritt zeigt der Verbindungszustand (Firmware-Update), die neue Version die Variable Firmware.
         *
         * @return bool true, wenn der Controller den Befehl angenommen hat
         */
        public function StartFirmwareUpdate(): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            return $this->RequestToIO(HTTP::POST, $this->SitePath() . sprintf(DeviceConfig::FirmwareUpgrade, $this->Mac())) !== false;
        }

        /**
         * Sammelt die Rohdaten des Geräts aus allen ausgewerteten Endpunkten, anonymisiert (für Testdaten von Nutzern).
         * Fehler einzelner Endpunkte werden mit aufgenommen und brechen nicht ab.
         * Rückgabe als Data-URL: Der Formular-Button gibt sie per echo aus, die Konsole bietet sie zum Download an.
         *
         * @return string|false Data-URL (application/json, Base64), false wenn Site oder MAC fehlen
         */
        public function CollectTestData(): string|false
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            $Data = ['module' => static::class, 'created' => date('c'), 'symcon' => IPS_GetKernelVersion() . ' (' . IPS_GetKernelPlatform() . ')'];
            $Devices = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . 'devices?page=1&pageSize=1000');
            if (array_key_exists(Flow::Error, $Devices)) {
                $Data['device'] = ['error' => $Devices[Flow::Error]];
            } else {
                $Own = array_filter($Devices[Flow::Result]['data'] ?? [], fn ($Device) => strtoupper((string) ($Device['mac'] ?? '')) === $this->Mac());
                $Data['device'] = array_values($Own)[0] ?? null;
            }
            foreach ($this->TestDataRequests() as $Label => [$Path, $ApiVersion]) {
                $Response = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf($Path, $this->Mac()), null, $ApiVersion);
                $Data[$Label] = array_key_exists(Flow::Error, $Response) ? ['error' => $Response[Flow::Error]] : $this->FilterTestData($Label, $Response[Flow::Result] ?? null);
            }
            $Map = [];
            return 'data:application/json;base64,' . base64_encode((string) json_encode(\Omada\Api\Protocol::Anonymize($Data, $Map), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        /**
         * Startet das Gerät neu.
         *
         * @return bool true, wenn der Controller den Befehl angenommen hat
         */
        public function Reboot(): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            return $this->RequestToIO(HTTP::POST, $this->DevicePath() . '/reboot') !== false;
        }

        /**
         * Schaltet die Ortungsfunktion (blinkende LED) des Geräts.
         *
         * @return bool true, wenn der Controller den Befehl angenommen hat
         */
        public function Locate(bool $Enable): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            if ($this->RequestToIO(HTTP::POST, $this->DevicePath() . '/locate', ['locateEnable' => $Enable]) === false) {
                return false;
            }
            $this->SetValue(Variables::Locate, $Enable);
            $this->RefreshTile();
            return true;
        }

        /**
         * Liest die Gerätekonfiguration (LED; bei Switches auch die Ports).
         * Fehler werden bei jedem Aufruf gemeldet (auch aus dem Timer).
         */
        public function UpdateConfig(): bool
        {
            // Ohne aktive Omada IO keine zyklische Abfrage; ein Aufruf von Hand meldet den Fehler weiterhin.
            $this->SetTimerInterval(DeviceConfig::Timer, $this->HasActiveParent() ? DeviceConfig::Interval * 1000 : 0);
            if (!$this->CheckConfiguration()) {
                return false;
            }
            // Geräte ohne allgemeine Konfiguration (Gateway): keine LED.
            if ($this->GeneralConfigPath() !== '') {
                $Result = $this->RequestToIO(HTTP::GET, $this->SitePath() . sprintf($this->GeneralConfigPath(), $this->Mac()));
                if (!is_array($Result)) {
                    return false;
                }
                $this->WriteValues(DeviceData::LedValues($Result));
            }
            $this->ConfigLoaded = true;
            // Neueste Firmware (optionale Zusatzabfrage: Fehler nur im Debug)
            $Firmware = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(DeviceConfig::FirmwareInfo, $this->Mac()));
            if (isset($Firmware[Flow::Result]) && is_array($Firmware[Flow::Result])) {
                $this->WriteValues(DeviceData::FirmwareValues($Firmware[Flow::Result]));
            } else {
                $this->SendDebug('Firmware', $Firmware[Flow::Error] ?? 'no data', 0);
            }
            // Health-Wert (optionale Zusatzabfrage: Fehler nur im Debug; nicht jeder Controller liefert einen Wert)
            $Health = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf($this->HealthPath(), $this->Mac()) . $this->HealthQuery());
            if (isset($Health[Flow::Result]) && is_array($Health[Flow::Result])) {
                $this->WriteValues(DeviceData::HealthValues($Health[Flow::Result]));
            } else {
                $this->SendDebug('Health', $Health[Flow::Error] ?? 'no data', 0);
            }
            $Success = $this->ConfigUpdated();
            $this->RefreshTile();
            return $Success;
        }

        /**
         * Stellt die LED des Geräts ein.
         *
         * @param int $Mode 0 = aus, 1 = an, 2 = Einstellung der Site
         */
        public function SetLed(int $Mode): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            if ($this->GeneralConfigPath() === '') {
                echo $this->Translate('This device has no LED setting.') . PHP_EOL;
                return false;
            }
            if (!in_array($Mode, DeviceConfig::LedModes, true)) {
                echo $this->Translate('Invalid LED mode.') . PHP_EOL;
                return false;
            }
            $Path = $this->SitePath() . sprintf($this->GeneralConfigPath(), $this->Mac());
            if ($this->RequestToIO(HTTP::PATCH, $Path, ['ledSetting' => $Mode]) === false) {
                return false;
            }
            $this->WriteValues(DeviceData::LedValues(['ledSetting' => $Mode]));
            $this->RefreshTile();
            return true;
        }

        /**
         * Liest alle Daten des Geräts sofort über die IO: Geräteliste, Gerätekonfiguration und Client-Liste.
         * Andere Instanzen und der Abfragezyklus der IO bleiben unberührt.
         */
        protected function ReadNow(): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            $Devices = $this->ReadSiteList('devices');
            if ($Devices === null) {
                return false;
            }
            $this->UpdateDevice($Devices);
            if ($this->MissingCount > 0) {
                echo $this->Translate('Device not found on the controller') . PHP_EOL;
                return false;
            }
            if (!$this->UpdateConfig()) {
                return false;
            }
            // Portnamen und PoE-Einstellung sind erst jetzt aktuell: Werte und Namen der Port-Variablen damit abgleichen.
            $this->UpdateDevice($Devices);
            $Clients = $this->ReadSiteList('clients');
            if ($Clients === null) {
                return false;
            }
            $this->UpdateClients($Clients);
            return true;
        }

        /**
         * Empfangs- und Senderate je Port als Variablen (nur Switches).
         */
        protected function WithPortTraffic(): bool
        {
            return false;
        }

        /**
         * Werte aus der Geräteliste vor dem Schreiben anpassen.
         *
         * @param array $Values [Ident => [Vorlage, Argument, Wert, …]]
         */
        protected function AdjustValues(array $Values): array
        {
            return $Values;
        }

        /**
         * Wird nach dem Schreiben der Werte aus der Geräteliste aufgerufen.
         */
        protected function DeviceUpdated(array $Device): void
        {
        }

        /**
         * Wird mit der Client-Liste der Site aufgerufen (nach den Zählern).
         */
        protected function ClientsUpdated(array $Clients): void
        {
        }

        /**
         * Zusätzliche Konfiguration nach der allgemeinen (z.B. Ports der Switches).
         */
        protected function ConfigUpdated(): bool
        {
            return true;
        }

        /**
         * Firmware für die Kachel: neueste Version und ob ein Update verfügbar ist.
         */
        protected function TileFirmware(): array
        {
            return [
                'latest' => $this->OwnValue(Variables::FirmwareLatest),
                'update' => $this->OwnValue(Variables::FirmwareUpdate) === true
            ];
        }

        /**
         * Endpunkte für die Testdaten: Bezeichnung => [Pfad relativ zu sites/{siteId}/ (%s = MAC), api-version].
         */
        protected function TestDataRequests(): array
        {
            $Requests = $this->GeneralConfigPath() !== '' ? ['generalConfig' => [$this->GeneralConfigPath(), '']] : [];
            $Requests['firmware'] = [DeviceConfig::FirmwareInfo, ''];
            $Requests['health'] = [$this->HealthPath() . $this->HealthQuery(), ''];
            return $Requests;
        }

        /**
         * Antwort eines Endpunkts für die Testdaten eingrenzen (z. B. auf das eigene Gerät).
         */
        protected function FilterTestData(string $Label, mixed $Result): mixed
        {
            return $Result;
        }

        /**
         * Pfad der Health-Details (relativ zu sites/{siteId}/, %s = MAC).
         */
        protected function HealthPath(): string
        {
            return DeviceConfig::HealthAp;
        }

        /**
         * Zeitraum der Health-Abfrage (letzte Stunde) als Query.
         */
        protected function HealthQuery(): string
        {
            $End = time() * 1000;
            return '?start=' . ($End - (DeviceConfig::HealthPeriod * 1000)) . '&end=' . $End;
        }

        /**
         * Zähler der verbundenen Clients aus der Client-Liste der Site.
         */
        protected function ClientCountValues(array $Clients): array
        {
            return DeviceData::ClientValues($Clients, $this->Mac(), is_array($this->Bands) ? $this->Bands : []);
        }

        /**
         * Pfad der allgemeinen Konfiguration (relativ zu sites/{siteId}/, %s = MAC), leer = keine.
         */
        protected function GeneralConfigPath(): string
        {
            return DeviceConfig::GeneralAp;
        }

        /**
         * Kachel neu zeichnen (Module mit Kachel überschreiben das).
         */
        protected function RefreshTile(): void
        {
        }

        /**
         * Löscht die Port-Variablen abgewählter Optionen (Hinweis im Formular).
         *
         * @param array $Options Eigenschaft => Vorlagen der Variablen (z. B. Property::PortOptions)
         */
        protected function RemoveDisabledPortVariables(array $Options): void
        {
            $Patterns = [];
            foreach ($Options as $Option => $Templates) {
                if (!$this->ReadPropertyBoolean($Option)) {
                    foreach ($Templates as $Template) {
                        $Patterns[] = '/^' . str_replace('%d', '\d+', $Template) . '$/';
                    }
                }
            }
            if (count($Patterns) === 0) {
                return;
            }
            foreach (IPS_GetChildrenIDs($this->InstanceID) as $ChildId) {
                $Ident = IPS_GetObject($ChildId)['ObjectIdent'];
                foreach ($Patterns as $Pattern) {
                    if (($Ident !== '') && preg_match($Pattern, $Ident)) {
                        $this->UnregisterVariable($Ident);
                        break;
                    }
                }
            }
        }

        /**
         * Wert einer eigenen Variable, null wenn sie (noch) nicht existiert.
         */
        protected function OwnValue(string $Ident): mixed
        {
            return $this->FindIDForIdent($Ident) ? $this->GetValue($Ident) : null;
        }

        /**
         * MAC des Geräts in der Schreibweise der API (AA-BB-CC-DD-EE-FF).
         */
        protected function Mac(): string
        {
            return strtoupper(str_replace(':', '-', trim($this->ReadPropertyString(Property::MAC))));
        }

        /**
         * Definitionstabelle der Gerätevariablen (für VariableWriter).
         */
        protected function VariableDefinitions(): array
        {
            return Variables::Definitions;
        }

        /**
         * lastSeen und uptime stammen nicht vom selben Zeitpunkt: kleine Sprünge der Startzeit ignorieren.
         */
        protected function SkipValue(string $Ident, mixed $Value): bool
        {
            return ($Ident === Variables::RunningSince) && (abs($this->GetValue($Ident) - $Value) < Status::StartTimeTolerance);
        }

        /**
         * Pfad der Site (mit abschließendem Schrägstrich).
         */
        protected function SitePath(): string
        {
            return 'sites/' . $this->ReadPropertyString(Property::SiteId) . '/';
        }

        /**
         * Statuswechsel der Omada IO: Ohne aktive IO wird die Gerätekonfiguration nicht mehr zyklisch gelesen.
         * Nach dem nächsten Polling der IO startet die Abfrage wieder (ConfigLoaded).
         */
        protected function IOChangeState(int $State): void
        {
            if ($State !== IS_ACTIVE) {
                $this->SetTimerInterval(DeviceConfig::Timer, 0);
                $this->ConfigLoaded = false;
            }
        }

        /**
         * Prüft vor einem Befehl, ob Site und MAC eingetragen sind.
         */
        protected function CheckConfiguration(): bool
        {
            if (($this->ReadPropertyString(Property::SiteId) === '') || ($this->Mac() === '')) {
                echo $this->Translate('Site ID and MAC address are required.') . PHP_EOL;
                return false;
            }
            return true;
        }

        /**
         * Übernimmt die Client-Liste der Site.
         */
        private function UpdateClients(array $Clients): void
        {
            if ($this->GetStatus() === IS_ACTIVE) {
                $this->WriteValues($this->ClientCountValues($Clients));
                $this->ClientsUpdated($Clients);
            }
        }

        /**
         * Liest eine Liste der Site (alle Seiten) über die IO.
         *
         * @return array|null null bei Fehler (Meldung ist ausgegeben)
         */
        private function ReadSiteList(string $List): ?array
        {
            $Items = [];
            $Page = 1;
            do {
                $Result = $this->RequestToIO(HTTP::GET, $this->SitePath() . $List . '?page=' . $Page . '&pageSize=' . DeviceConfig::ListPageSize);
                if (!is_array($Result)) {
                    return null;
                }
                $Data = $Result['data'] ?? [];
                $Items = array_merge($Items, $Data);
                $Page++;
            } while ((count($Data) > 0) && (count($Items) < (int) ($Result['totalRows'] ?? 0)));
            return $Items;
        }

        /**
         * Pfad des Geräts für Befehle (Reboot, Locate).
         */
        private function DevicePath(): string
        {
            return $this->SitePath() . 'devices/' . $this->Mac();
        }

        /**
         * Sucht das eigene Gerät in der Geräteliste und schreibt die Werte.
         * Fehlt das Gerät mehrfach in Folge, wechselt der Instanzstatus.
         */
        private function UpdateDevice(array $Devices): void
        {
            $Mac = $this->Mac();
            if ($Mac === '') {
                return;
            }
            foreach ($Devices as $Device) {
                if (strtoupper((string) ($Device['mac'] ?? '')) !== $Mac) {
                    continue;
                }
                $this->MissingCount = 0;
                if ($this->GetStatus() !== IS_ACTIVE) {
                    $this->SetStatus(IS_ACTIVE);
                }
                $this->Bands = DeviceData::RadioBands($Device);
                $this->WriteValues($this->AdjustValues(array_merge(
                    DeviceData::CommonValues($Device),
                    DeviceData::AccessPointValues($Device),
                    DeviceData::SwitchValues($Device, $this->WithPortTraffic())
                )));
                // „Update verfügbar“ bei jedem Polling mit der installierten Firmware abgleichen (nach einem Update sofort aktuell)
                $Latest = $this->OwnValue(Variables::FirmwareLatest);
                if (is_string($Latest) && ($Latest !== '') && is_string($Device['firmwareVersion'] ?? null)) {
                    $this->WriteValues(DeviceData::FirmwareValues(['curFwVer' => $Device['firmwareVersion'], 'lastFwVer' => $Latest]));
                }
                $this->DeviceUpdated($Device);
                // Gerätekonfiguration kurz nach dem ersten Polling lesen (danach im eigenen Intervall).
                if (!$this->ConfigLoaded) {
                    $this->SetTimerInterval(DeviceConfig::Timer, DeviceConfig::StartDelay);
                }
                return;
            }
            $this->MissingCount = $this->MissingCount + 1;
            $this->SendDebug('Device missing', $Mac . ' (' . $this->MissingCount . ')', 0);
            if (($this->MissingCount >= Status::MissingLimit) && ($this->GetStatus() !== Status::NotFound)) {
                $this->SetStatus(Status::NotFound);
            }
        }
    }

    /**
     * Gemeinsame Basis der Switch-Instanzen (Switch und Agile Series Switch).
     * Zusätzlich zur Geräteliste: Port-Konfiguration mit PoE-Schaltern.
     *
     * @property int[] $PoePorts Ports mit PoE aus der Geräteliste
     * @property array $Profiles Port => Profil-ID aus der Port-Konfiguration
     * @property int[] $PoeOff Ports, deren PoE laut Konfiguration aus ist
     * @property int[] $Ports alle Ports aus der Geräteliste
     * @property array $PortNames Port => Name aus der Port-Konfiguration
     * @property int[] $ControllerPorts Ports, an denen der Controller hängt (aus der Topologie)
     * @property int[] $LagPorts Ports in einem LAG laut Port-Konfiguration (ohne Nummer)
     * @property array $PortInfo Port => [code, speed, duplex, phys, lag, lagPorts, lagType] (DeviceData::SwitchPortInfo)
     * @property array $PortState Port => [link, poe, rx, tx, enable, poeEnable] für die Kachel (unabhängig von den Variablen)
     */
    abstract class OmadaSwitchBase extends OmadaDevice
    {
        use Tile;
        use PortNaming;

        /** Texte des Kachel-Skripts (libs/tile/switch.js). */
        private const TileTexts = ['Speed', 'half duplex', 'Type', 'WAN', 'LAN', 'USB', 'Combo', 'LAG', 'Ports %s', 'Static', 'Receive', 'Transmit', 'Port %d', 'Connected', 'Port active', 'Port inactive', 'Disable port', 'Enable port', 'PoE on', 'Switch PoE off', 'Switch PoE on', 'Protected: connection to the controller or entered as protected port', 'Link', 'Disable port %d (%s)? Connected devices lose their connection.', 'Enable port %d (%s)?', 'PoE', 'PoE off', 'Off', 'On', 'Site setting', 'LED', 'Reboot', 'Reboot the switch?', 'No link', 'Unknown', 'Ports up', 'CPU', 'Memory', 'Clients', 'No port data yet', 'Switch PoE off at port %d (%s)?', 'Switch PoE on at port %d (%s)?', 'Restart PoE', 'Restart PoE at port %d (%s)? The connected device is switched off briefly.', 'Firmware update available: %s', 'Update firmware', 'Update the firmware to %s? The device restarts and is unavailable for a few minutes.', 'Ports'];

        /**
         * Interne Funktion des SDK.
         */
        public function Create(): void
        {
            //Never delete this line!
            parent::Create();
            $this->RegisterPropertyBoolean(Property::PortTraffic, false);
            $this->RegisterPropertyBoolean(Property::PortLink, false);
            $this->RegisterPropertyBoolean(Property::PortSpeed, false);
            $this->RegisterPropertyBoolean(Property::PortPoe, false);
            $this->RegisterPropertyBoolean(Property::PortSwitch, false);
            $this->RegisterPropertyBoolean(Property::PortPoeSwitch, false);
            $this->RegisterPropertyString(Property::ProtectedPorts, '');
            $this->RegisterNameOptions();
            $this->PortState = [];
            $this->ControllerPorts = [];
            $this->PoePorts = [];
            $this->Profiles = [];
            $this->PoeOff = [];
            $this->Ports = [];
            $this->PortNames = [];
            $this->LagPorts = [];
            $this->PortInfo = [];
        }

        /**
         * Interne Funktion des SDK.
         */
        public function ApplyChanges(): void
        {
            $this->PoePorts = [];
            $this->Profiles = [];
            $this->PoeOff = [];
            $this->Ports = [];
            $this->PortNames = [];
            $this->ControllerPorts = [];
            $this->LagPorts = [];
            $this->PortInfo = [];
            $this->PortState = [];
            //Never delete this line!
            parent::ApplyChanges();
            $this->RemoveDisabledPortVariables(Property::PortOptions);
            $this->RegisterTile();
        }

        /**
         * Interne Funktion des SDK.
         */
        public function RequestAction(string $Ident, mixed $Value): void
        {
            if ($this->ProcessTileAction($Ident, $Value) || $this->ProcessNamePreview($Ident, $Value)) {
                return;
            }
            if ($Ident === Tile\Action::PoeRecovery) {
                $this->RecoverPoe((int) $Value);
                return;
            }
            if (preg_match('/^' . str_replace('%d', '(\d+)', Variables::PortPoeEnable) . '$/', $Ident, $Match)) {
                $this->SetPortPoe((int) $Match[1], (bool) $Value);
                return;
            }
            if (preg_match('/^' . str_replace('%d', '(\d+)', Variables::PortEnable) . '$/', $Ident, $Match)) {
                $this->SetPortEnabled((int) $Match[1], (bool) $Value);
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
         * Schaltet PoE an einem Port.
         * Aktiviert dabei am Port „Profil überschreiben“ (sonst ignoriert der Controller die Einstellung).
         */
        public function SetPortPoe(int $Port, bool $Enable): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            if (!in_array($Port, $this->PoePorts, true)) {
                echo sprintf($this->Translate('Port %d does not support PoE.'), $Port) . PHP_EOL;
                return false;
            }
            if (!isset($this->Profiles[$Port])) {
                // Profil-ID fehlt noch (Konfiguration noch nicht gelesen).
                if (!$this->LoadPortConfig() || !isset($this->Profiles[$Port])) {
                    echo sprintf($this->Translate('Port %d does not exist.'), $Port) . PHP_EOL;
                    return false;
                }
            }
            $Path = $this->SitePath() . sprintf(SwitchConfig::PortPath, $this->Mac(), $Port);
            if ($this->RequestToIO(HTTP::PATCH, $Path, DeviceData::PoeBody($this->Profiles[$Port], $Enable)) === false) {
                return false;
            }
            $PoeOff = array_values(array_diff($this->PoeOff, [$Port]));
            if (!$Enable) {
                $PoeOff[] = $Port;
            }
            $this->PoeOff = $PoeOff;
            $State = $this->PortState;
            $State[$Port]['poeEnable'] = $Enable;
            if (!$Enable) {
                $State[$Port]['poe'] = 0.0;
            }
            $this->PortState = $State;
            $Values = [sprintf(Variables::PortPoeEnable, $Port) => $Enable];
            if (!$Enable) {
                $Values[sprintf(Variables::PortPoe, $Port)] = 0.0;
            }
            foreach ($Values as $Ident => $Value) {
                if ($this->FindIDForIdent($Ident)) {
                    $this->SetValue($Ident, $Value);
                }
            }
            $this->PushTile();
            return true;
        }

        /**
         * Schaltet einen Port ein oder aus.
         * Ports zum Controller (Topologie) und eingetragene geschützte Ports lassen sich nicht ausschalten.
         */
        public function SetPortEnabled(int $Port, bool $Enable): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            if (!in_array($Port, $this->Ports, true)) {
                echo sprintf($this->Translate('Port %d does not exist.'), $Port) . PHP_EOL;
                return false;
            }
            if (!$Enable && in_array($Port, $this->ProtectedPorts(), true)) {
                echo sprintf($this->Translate('Port %d is protected and cannot be disabled.'), $Port) . PHP_EOL;
                return false;
            }
            $Path = $this->SitePath() . sprintf(SwitchConfig::PortStatusPath, $this->Mac(), $Port);
            if ($this->RequestToIO(HTTP::PUT, $Path, ['status' => $Enable ? 1 : 0]) === false) {
                return false;
            }
            $State = $this->PortState;
            $State[$Port]['enable'] = $Enable;
            $this->PortState = $State;
            $Ident = sprintf(Variables::PortEnable, $Port);
            if ($this->FindIDForIdent($Ident)) {
                $this->SetValue($Ident, $Enable);
            }
            $this->PushTile();
            return true;
        }

        /**
         * Startet die PoE-Versorgung eines Ports neu (Gerät am Port wird kurz ausgeschaltet).
         * Geschützte Ports (Controller, Eigenschaft) sind ausgenommen.
         *
         * @return bool true, wenn der Switch den Neustart bestätigt hat
         */
        public function RecoverPoe(int $Port): bool
        {
            if (!$this->CheckConfiguration()) {
                return false;
            }
            if (!in_array($Port, $this->PoePorts, true)) {
                echo sprintf($this->Translate('Port %d does not support PoE.'), $Port) . PHP_EOL;
                return false;
            }
            if (in_array($Port, $this->ProtectedPorts(), true)) {
                echo sprintf($this->Translate('Port %d is protected.'), $Port) . PHP_EOL;
                return false;
            }
            $Result = $this->RequestToIO(HTTP::POST, $this->SitePath() . sprintf(SwitchConfig::PoeRecoveryPath, $this->Mac()), ['ports' => [$Port]]);
            if ($Result === false) {
                return false;
            }
            $Error = DeviceData::PoeRecoveryError($Result);
            if ($Error !== null) {
                echo sprintf($this->Translate('PoE restart failed at port %d: %s'), $Port, $Error) . PHP_EOL;
                return false;
            }
            $this->SendDebug('PoE recovery', 'port ' . $Port . ': ' . json_encode($Result), 0);
            return true;
        }

        /**
         * Daten der Kachel: Kennzahlen und je Port Link, Geschwindigkeit, Anschlussart, LAG, PoE-Leistung, PoE-Schalter und Raten.
         */
        protected function GetTileData(): array
        {
            $Ports = [];
            $Names = $this->PortNames;
            $Protected = $this->ProtectedPorts();
            $State = is_array($this->PortState) ? $this->PortState : [];
            $PoePorts = $this->PoePorts;
            $Info = is_array($this->PortInfo) ? $this->PortInfo : [];
            $LagPorts = is_array($this->LagPorts) ? $this->LagPorts : [];
            foreach ($this->Ports as $Port) {
                $Values = $State[$Port] ?? [];
                $Detail = $Info[$Port] ?? [];
                $Ports[] = [
                    'port'      => $Port,
                    'name'      => (string) ($Names[$Port] ?? ''),
                    'link'      => $Values['link'] ?? null,
                    'speed'     => $Detail['speed'] ?? null,
                    'duplex'    => $Detail['duplex'] ?? null,
                    'phys'      => $Detail['phys'] ?? null,
                    // LAG ohne Nummer (0), wenn nur die Port-Konfiguration ihn meldet
                    'lag'       => $Detail['lag'] ?? (in_array($Port, $LagPorts, true) ? 0 : null),
                    'lagPorts'  => $Detail['lagPorts'] ?? [],
                    'lagType'   => $Detail['lagType'] ?? null,
                    'poe'       => $Values['poe'] ?? null,
                    'poeEnable' => $this->TileSwitch(sprintf(Variables::PortPoeEnable, $Port), $Values['poeEnable'] ?? null),
                    'enable'    => $this->TileSwitch(sprintf(Variables::PortEnable, $Port), $Values['enable'] ?? null),
                    'protected' => in_array($Port, $Protected, true),
                    'poePort'   => in_array($Port, $PoePorts, true),
                    'rx'        => $Values['rx'] ?? null,
                    'tx'        => $Values['tx'] ?? null
                ];
            }
            return [
                'status'    => $this->TileVariable(Variables::Status),
                'cpu'       => $this->TileVariable(Variables::CpuUtil),
                'mem'       => $this->TileVariable(Variables::MemUtil),
                'clients'   => $this->TileVariable(Variables::Clients),
                'poePower'  => $this->TileVariable(Variables::PoePower),
                'poeRemain' => $this->TileVariable(Variables::PoeRemain),
                'led'       => $this->TileVariable(Variables::Led),
                'firmware'  => $this->TileFirmware(),
                'ports'     => $Ports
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
         * Gemeinsames Kachel-Skript beider Switch-Module.
         */
        protected function GetTileScriptFile(): string
        {
            return __DIR__ . '/tile/switch.js';
        }

        /**
         * Gemeinsame Port-Anzeige von Switch und Gateway.
         */
        protected function GetTileSharedScript(): string
        {
            return file_get_contents(__DIR__ . '/tile/ports.js');
        }

        /**
         * Pfad der Port-Konfiguration (mit %s für die MAC).
         */
        abstract protected function InfoPath(): string;

        /**
         * Testdaten zusätzlich mit der Port-Konfiguration.
         */
        protected function TestDataRequests(): array
        {
            return array_merge(parent::TestDataRequests(), [
                'switch'    => [$this->InfoPath(), ''],
                'portsView' => [sprintf(SwitchConfig::PortOverviewPath, 1, SwitchConfig::PortOverviewPageSize), '']
            ]);
        }

        /**
         * Von der Port-Übersicht der Site nur die Ports dieses Switches in die Testdaten übernehmen.
         */
        protected function FilterTestData(string $Label, mixed $Result): mixed
        {
            if (($Label === 'portsView') && is_array($Result['data'] ?? null)) {
                $Result['data'] = array_values(array_filter($Result['data'], fn ($Port) => strtoupper((string) ($Port['switchMac'] ?? '')) === $this->Mac()));
            }
            return $Result;
        }

        /**
         * Health-Details der Switches.
         */
        protected function HealthPath(): string
        {
            return DeviceConfig::HealthSwitch;
        }

        /**
         * Empfangs- und Senderate je Port immer berechnen (Kachel); als Variablen nur mit Option (FilterPortValues).
         */
        protected function WithPortTraffic(): bool
        {
            return true;
        }

        /**
         * Abgeschaltete PoE-Ports: Der Controller meldet weiter die letzten Messwerte (live geprüft),
         * daher Leistung 0 W, solange PoE laut Konfiguration aus ist.
         */
        protected function AdjustValues(array $Values): array
        {
            foreach ($this->PoeOff as $Port) {
                $Ident = sprintf(Variables::PortPoe, $Port);
                if (isset($Values[$Ident])) {
                    $Values[$Ident][2] = 0.0;
                }
            }
            // Puffer der Kachel immer, Variablen nur für gewählte Optionen
            $Old = is_array($this->PortState) ? $this->PortState : [];
            $New = DeviceData::UpdatePortState($Old, $Values);
            $this->PortState = $New;
            if (DeviceData::LinkChanged($Old, $New)) {
                // Geschwindigkeit ist veraltet: Konfiguration gleich neu lesen statt erst im nächsten Intervall (siehe UpdateDevice)
                $this->ConfigLoaded = false;
            }
            return DeviceData::FilterPortValues($Values, $this->PortOptionStates());
        }

        /**
         * Merkt sich die Ports und PoE-Ports aus der Geräteliste.
         */
        protected function DeviceUpdated(array $Device): void
        {
            $this->PoePorts = DeviceData::PoePorts($Device);
            $this->Ports = DeviceData::SwitchPorts($Device);
            $this->PushTile();
        }

        /**
         * Port-Konfiguration nach der allgemeinen Konfiguration lesen.
         */
        protected function ConfigUpdated(): bool
        {
            return $this->LoadPortConfig();
        }

        /**
         * Kachel neu zeichnen.
         */
        protected function RefreshTile(): void
        {
            $this->PushTile();
        }

        /**
         * Portname aus der Port-Konfiguration; null, solange sie noch nicht gelesen wurde.
         */
        protected function PortName(int $Port): ?string
        {
            $Names = $this->PortNames;
            if (!is_array($Names) || (count($Names) === 0)) {
                return null;
            }
            return trim((string) ($Names[$Port] ?? ''));
        }

        /**
         * Geschützte Ports: Controller-Port aus der Topologie und Eigenschaft „Geschützte Ports“.
         *
         * @return int[]
         */
        protected function ProtectedPorts(): array
        {
            return array_values(array_unique(array_merge($this->ControllerPorts, DeviceData::ParsePorts($this->ReadPropertyString(Property::ProtectedPorts)))));
        }

        /**
         * Zustand der Port-Optionen: Eigenschaft => gewählt.
         */
        private function PortOptionStates(): array
        {
            $States = [];
            foreach (array_keys(Property::PortOptions) as $Option) {
                $States[$Option] = $this->ReadPropertyBoolean($Option);
            }
            return $States;
        }

        /**
         * Schalter für die Kachel: vorhandene Variable (beachtet eine vom Nutzer abgeschaltete Aktion).
         * Ohne Variable nur der Zustand aus dem Puffer, ohne Ident und nicht schaltbar.
         */
        private function TileSwitch(string $Ident, ?bool $Value): ?array
        {
            $Variable = $this->TileVariable($Ident);
            if ($Variable !== null) {
                return $Variable;
            }
            return ($Value === null) ? null : ['ident' => '', 'value' => $Value, 'action' => false];
        }

        /**
         * Liest Geschwindigkeit, Anschlussart und LAG der Ports (optionale Zusatzabfrage: Fehler nur im Debug).
         * Der Controller liefert die Ports aller Switches der Site, eine Filterung kennt die API nicht.
         */
        private function LoadPortInfo(): void
        {
            $Ports = [];
            $Page = 1;
            do {
                $Response = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . sprintf(SwitchConfig::PortOverviewPath, $Page, SwitchConfig::PortOverviewPageSize));
                $Data = $Response[Flow::Result]['data'] ?? null;
                if (!is_array($Data)) {
                    $this->SendDebug('Port overview', $Response[Flow::Error] ?? 'no data', 0);
                    // Keine veralteten Werte zeigen
                    $this->PortInfo = [];
                    return;
                }
                $Ports = array_merge($Ports, $Data);
                $Page++;
            } while ((count($Data) > 0) && (count($Ports) < (int) ($Response[Flow::Result]['totalRows'] ?? 0)));
            $this->PortInfo = DeviceData::SwitchPortInfo($Ports, $this->Mac());
        }

        /**
         * Liest die Port-Konfiguration (PoE an/aus, Profile, Namen) des Switches.
         */
        private function LoadPortConfig(): bool
        {
            $Result = $this->RequestToIO(HTTP::GET, $this->SitePath() . sprintf($this->InfoPath(), $this->Mac()));
            if (!is_array($Result)) {
                return false;
            }
            $Config = DeviceData::PortConfig($Result, $this->PoePorts);
            $this->Profiles = $Config['Profiles'];
            $this->PortNames = $Config['Names'];
            $this->LagPorts = $Config['Lag'];
            $this->LoadPortInfo();
            $PoeOff = [];
            foreach ($Config['Values'] as [, $Port, $Enabled]) {
                if (!$Enabled) {
                    $PoeOff[] = $Port;
                }
            }
            $this->PoeOff = $PoeOff;
            $this->PortState = DeviceData::UpdatePortState(is_array($this->PortState) ? $this->PortState : [], $Config['Values']);
            $this->WriteValues(DeviceData::FilterPortValues($Config['Values'] + DeviceData::PortSpeedValues($this->PortInfo), $this->PortOptionStates()));
            // Controller-Port aus der Topologie (optionale Zusatzabfrage: Fehler nur im Debug)
            $Topology = $this->RequestToIOSilent(HTTP::GET, $this->SitePath() . SwitchConfig::TopologyPath, null, 'v2');
            if (isset($Topology[Flow::Result]) && is_array($Topology[Flow::Result])) {
                $this->ControllerPorts = DeviceData::ControllerPorts($Topology[Flow::Result], $this->Mac());
            } else {
                $this->SendDebug('Topology', $Topology[Flow::Error] ?? 'no data', 0);
            }
            return true;
        }
    }
}
