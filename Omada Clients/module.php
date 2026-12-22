<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaClients {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaClients {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/ParentIOHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';
require_once dirname(__DIR__) . '/libs/OmadaTile.php';

use Omada\Clients\Api;
use Omada\Clients\ClientDetails;
use Omada\Clients\ClientList;
use Omada\Clients\Presence;
use Omada\Clients\Property;
use Omada\Clients\Variables;
use Omada\Flow;
use Omada\HTTP;

/**
 * Clients einer Site des Omada Controllers.
 * Zählt die Online-Clients (gesamt, WLAN, LAN, Gäste) und meldet die Anwesenheit ausgewählter Clients.
 * Daten aus dem Polling der Omada IO; Syslog-Ereignisse „online“ wirken sofort.
 * Clients sperren, entsperren und neu verbinden; Kachel mit Client-Liste und Anwesenheit.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 *
 * @property array $Online Online-Clients kompakt (ClientList::Online)
 * @property array $Blocked gesperrte Clients (ClientList::Blocked)
 * @property int $ParentID ID der verbundenen Omada IO (ParentIOHelper)
 * @property bool $Unsupported Controller kennt die Client-Abfrage per POST v2 nicht (-1600): Ersatz über GET clients und insight/clients
 * @property bool $KnownUnsupported Controller kennt auch GET insight/clients nicht (-1600): im Formular nur Online-Clients, keine gesperrten Clients
 */
class OmadaClients extends IPSModuleStrict
{
    use \Omada\FindIdent;
    use \OmadaClients\BufferHelper;
    use \OmadaClients\InstanceStatus {
        \OmadaClients\InstanceStatus::MessageSink as IOMessageSink;
        \OmadaClients\InstanceStatus::RequestAction as IORequestAction;
    }
    use \Omada\RequestToIO;
    use \Omada\Tile;

    /** Texte des Kachel-Skripts (libs/tile/clients.js). */
    private const TileTexts = ['Clients online', 'Wireless', 'Wired', 'Guest', 'Present', 'Absent', 'Blocked', 'Block', 'Unblock', 'Reconnect', 'Port %d', 'Block %s?', 'Unblock %s?', 'Reconnect %s?', 'No clients', 'Search', 'online'];

    /** Seitengröße der Client-Liste im Formular (Maximum der API). */
    private const PageSize = 1000;

    /**
     * Einträge je Liste in den Testdaten.
     */
    private const TestDataPageSize = 50;

    /** Name des Hinweises im Formular, wenn nur Online-Clients verfügbar sind. */
    private const OnlineOnlyLabel = 'OnlineOnly';

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyString(Property::SiteId, '');
        $this->RegisterPropertyString(Property::Tracked, '[]');
        $this->RegisterPropertyBoolean(Property::ClientDetails, false);
        $this->RegisterTimer(Api::Timer, 0, 'OMADA_UpdateBlockedClients($_IPS["TARGET"]);');
        $this->Online = [];
        $this->Blocked = [];
        $this->Unsupported = false;
        $this->KnownUnsupported = false;
        $this->ParentID = 0;
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        // Verbinden, Trennen und Status der Omada IO beobachten (IOChangeState).
        $this->RegisterMessage($this->InstanceID, FM_CONNECT);
        $this->RegisterMessage($this->InstanceID, FM_DISCONNECT);
        $this->RegisterParent();
        $this->Online = [];
        $this->Blocked = [];
        // Nach Änderungen (z.B. Controller aktualisiert) die Abfrage per POST v2 erneut versuchen.
        $this->Unsupported = false;
        $this->KnownUnsupported = false;
        $this->RegisterTile();
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        $this->SetSummary($SiteId);
        if ($SiteId === '') {
            $this->SetReceiveDataFilter('.*"Type":"__none__".*');
            $this->SetTimerInterval(Api::Timer, 0);
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        // Gesperrte Clients kurz nach dem Start, danach im eigenen Intervall lesen; nur bei aktiver Omada IO.
        $this->SetTimerInterval(Api::Timer, $this->HasActiveParent() ? Api::StartDelay : 0);
        foreach (Variables::Definitions as $Ident => [$Name, $Position, $Icon]) {
            $this->RegisterVariableInteger($Ident, $this->Translate($Name), Variables::Presentation($Icon), $Position);
        }
        $this->MaintainPresenceVariables();
        // Nur Client-Liste und Ereignisse der eigenen Site von der IO empfangen.
        $this->SetReceiveDataFilter('.*"' . Flow::SiteId . '":"' . preg_quote($SiteId, '/') . '".*"' . Flow::Type . '":"(' . Flow::TypeClients . '|' . Flow::TypeEvent . ')".*');
        $this->SetStatus(IS_ACTIVE);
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
     * Client-Liste der Site aus dem Polling der IO bzw. Ereignis aus dem Syslog.
     */
    public function ReceiveData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        switch ($Data[Flow::Type] ?? '') {
            case Flow::TypeClients:
                $List = $Data[Flow::Data] ?? [];
                foreach (Variables::Count($List) as $Ident => $Value) {
                    $this->SetValue($Ident, $Value);
                }
                $Tracked = Presence::TrackedClients($this->ReadPropertyString(Property::Tracked));
                foreach (Presence::FromOnlineList($List, array_keys($Tracked)) as $Mac => $Present) {
                    $this->SetPresence($Mac, $Present);
                }
                if ($this->ReadPropertyBoolean(Property::ClientDetails)) {
                    $this->WriteDetails(ClientDetails::Values($List, array_keys($Tracked), time()), $Tracked);
                }
                $this->Online = ClientList::Online($List);
                $this->PushTile();
                break;
            case Flow::TypeEvent:
                // Nur „online“ sofort übernehmen. „offline“ klärt die Abfrage, die die IO
                // kurz nach jedem Ereignis startet (sonst kurze Abwesenheit beim Roaming).
                $Event = $Data[Flow::Data] ?? [];
                if (($Event['Online'] ?? false) === true) {
                    $Mac = Presence::NormalizeMac((string) ($Event['Client'] ?? ''));
                    if (array_key_exists($Mac, Presence::TrackedClients($this->ReadPropertyString(Property::Tracked)))) {
                        $this->SendDebug('Event online', $Mac, 0);
                        $this->SetPresence($Mac, true);
                        $this->PushTile();
                    }
                }
                break;
        }
        return '';
    }

    /**
     * Interne Funktion des SDK.
     * Bedienung aus der Kachel (Wert = MAC des Clients).
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return;
        }
        if ($this->ProcessTileAction($Ident, $Value)) {
            return;
        }
        switch ($Ident) {
            case Api::TileBlock:
                $this->BlockClient((string) $Value);
                return;
            case Api::TileUnblock:
                $this->UnblockClient((string) $Value);
                return;
            case Api::TileReconnect:
                $this->ReconnectClient((string) $Value);
                return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    /**
     * Sperrt einen Client (kein Zugang mehr zum Netz).
     *
     * @param string $Mac MAC des Clients (AA-BB-CC-DD-EE-FF oder mit Doppelpunkten)
     */
    public function BlockClient(string $Mac): bool
    {
        return $this->ClientCommand(Api::Block, $Mac);
    }

    /**
     * Hebt die Sperre eines Clients auf.
     */
    public function UnblockClient(string $Mac): bool
    {
        return $this->ClientCommand(Api::Unblock, $Mac);
    }

    /**
     * Trennt einen WLAN-Client, damit er sich neu verbindet.
     */
    public function ReconnectClient(string $Mac): bool
    {
        return $this->ClientCommand(Api::Reconnect, $Mac);
    }

    /**
     * Sammelt die Rohdaten der Client-Abfragen (anonymisiert) für die Fehlersuche.
     * Je Liste nur die erste Seite mit TestDataPageSize Einträgen.
     *
     * @return string|false Data-URL (application/json, Base64), false ohne Site-ID
     */
    public function CollectTestData(): string|false
    {
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        if ($SiteId === '') {
            echo $this->Translate('Site ID is required.') . PHP_EOL;
            return false;
        }
        $Base = 'sites/' . $SiteId . '/' . Api::Clients;
        $Data = ['module' => static::class, 'created' => date('c'), 'symcon' => IPS_GetKernelVersion() . ' (' . IPS_GetKernelPlatform() . ')'];
        $Requests = [
            // Online-Clients wie beim Polling der IO
            'online'  => [HTTP::GET, $Base . '?page=1&pageSize=' . self::TestDataPageSize, null, ''],
            // Alle bekannten Clients (Formular) und gesperrte Clients (Kachel)
            'known'   => [HTTP::POST, $Base, ['page' => 1, 'pageSize' => self::TestDataPageSize, 'scope' => 0], 'v2'],
            'blocked' => [HTTP::POST, $Base, ['page' => 1, 'pageSize' => self::TestDataPageSize, 'scope' => Api::ScopeBlocked], 'v2'],
            // Ersatz für beide, wenn der Controller POST v2 nicht kennt (-1600)
            'insight' => [HTTP::GET, 'sites/' . $SiteId . '/' . Api::KnownClients . '?page=1&pageSize=' . self::TestDataPageSize, null, '']
        ];
        foreach ($Requests as $Label => [$Method, $Path, $Body, $ApiVersion]) {
            $Response = $this->RequestToIOSilent($Method, $Path, $Body, $ApiVersion);
            $Data[$Label] = array_key_exists(Flow::Error, $Response) ? ['error' => $Response[Flow::Error]] : ($Response[Flow::Result] ?? null);
        }
        $Map = [];
        return 'data:application/json;base64,' . base64_encode((string) json_encode(\Omada\Api\Protocol::Anonymize($Data, $Map), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Liest die gesperrten Clients (für die Kachel).
     * Fehler werden bei jedem Aufruf gemeldet (auch aus dem Timer).
     */
    public function UpdateBlockedClients(): bool
    {
        // Ohne aktive Omada IO keine zyklische Abfrage; ein Aufruf von Hand meldet den Fehler weiterhin.
        $this->SetTimerInterval(Api::Timer, $this->HasActiveParent() ? Api::Interval * 1000 : 0);
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        if ($SiteId === '') {
            echo $this->Translate('Site ID is required.') . PHP_EOL;
            return false;
        }
        if (!$this->Unsupported) {
            $Response = $this->RequestToIOSilent(HTTP::POST, 'sites/' . $SiteId . '/' . Api::Clients, ['page' => 1, 'pageSize' => self::PageSize, 'scope' => Api::ScopeBlocked], 'v2');
            if (!\Omada\Api\Protocol::IsUnsupported($Response)) {
                if (array_key_exists(Flow::Error, $Response)) {
                    echo $Response[Flow::Error] . PHP_EOL;
                    return false;
                }
                $this->Blocked = ClientList::Blocked($Response[Flow::Result]['data'] ?? []);
                $this->PushTile();
                return true;
            }
            // Ältere Controller kennen die Abfrage nicht: merken und künftig den Ersatz nutzen, nur Debug.
            $this->Unsupported = true;
            $this->SendDebug('Blocked clients', $Response[Flow::Error], 0);
        }
        // Ersatz: gesperrte Clients aus der Liste der bekannten Clients.
        $Known = $this->RequestKnownClients($SiteId);
        if ($Known === null) {
            $this->SendDebug('Blocked clients', 'not supported by the controller (' . \Omada\Api\Protocol::UnsupportedPath . ')', 0);
            $this->SetTimerInterval(Api::Timer, 0);
            return false;
        }
        if (array_key_exists(Flow::Error, $Known)) {
            echo $Known[Flow::Error] . PHP_EOL;
            return false;
        }
        $this->Blocked = ClientList::BlockedFromKnown($Known[Flow::Result]['data'] ?? []);
        $this->PushTile();
        return true;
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
        $Tracked = Presence::TrackedClients($this->ReadPropertyString(Property::Tracked));
        $Known = [];
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        // Nur Online-Clients verfügbar (Controller kennt weder POST v2 noch insight/clients).
        $OnlineOnly = false;
        $Error = '';
        if ($SiteId !== '') {
            $Response = null;
            if (!$this->Unsupported) {
                // Alle bekannten Clients inkl. offline per POST mit api-version v2.
                $Response = $this->RequestToIOSilent(HTTP::POST, 'sites/' . $SiteId . '/' . Api::Clients, ['page' => 1, 'pageSize' => self::PageSize, 'scope' => Api::ScopeAll], 'v2');
                if (\Omada\Api\Protocol::IsUnsupported($Response)) {
                    // Ältere Controller kennen die Abfrage nicht: merken und künftig den Ersatz nutzen, nur Debug.
                    $this->Unsupported = true;
                    $this->SendDebug('Known clients', $Response[Flow::Error], 0);
                    $Response = null;
                }
            }
            if ($Response === null) {
                [$Known, $OnlineOnly, $Error] = $this->KnownClientsFallback($SiteId);
            } elseif (array_key_exists(Flow::Error, $Response)) {
                $Error = $Response[Flow::Error];
            } else {
                $Known = $Response[Flow::Result]['data'] ?? [];
            }
        }
        if ($Error !== '') {
            $this->SendDebug('Error', $Error, 0);
            $Form['actions'][] = [
                'type'  => 'PopupAlert',
                'popup' => ['items' => [['type' => 'Label', 'caption' => $Error]]]
            ];
        }
        $Texts = [
            'Wireless' => $this->Translate('Wireless'),
            'Wired'    => $this->Translate('Wired'),
            'Offline'  => $this->Translate('Offline'),
            // Ohne Liste der bekannten Clients sind fehlende überwachte Clients nur offline.
            'Unknown'  => $this->Translate($OnlineOnly ? 'Offline' : 'Not known to the controller')
        ];
        foreach ($Form['elements'] as &$Element) {
            switch ($Element['name'] ?? '') {
                case Property::Tracked:
                    $Element['values'] = Presence::FormRows($Known, $Tracked, $Texts);
                    break;
                case self::OnlineOnlyLabel:
                    $Element['visible'] = $OnlineOnly;
                    break;
            }
        }
        unset($Element);
        return json_encode($Form);
    }

    /**
     * Statuswechsel der Omada IO: gesperrte Clients nur bei aktiver IO zyklisch lesen.
     */
    protected function IOChangeState(int $State): void
    {
        if (($State === IS_ACTIVE) && ($this->ReadPropertyString(Property::SiteId) !== '')) {
            $this->SetTimerInterval(Api::Timer, Api::StartDelay);
        } else {
            $this->SetTimerInterval(Api::Timer, 0);
        }
    }
    /**
     * Daten der Kachel: Zähler, Anwesenheit der überwachten Clients, Online-Liste und gesperrte Clients.
     */
    protected function GetTileData(): array
    {
        $Tracked = [];
        foreach (Presence::TrackedClients($this->ReadPropertyString(Property::Tracked)) as $Mac => $Name) {
            $Variable = $this->TileVariable(Presence::Ident($Mac));
            if ($Variable !== null) {
                $Variable['mac'] = $Mac;
                $Tracked[] = $Variable;
            }
        }
        $Counts = [];
        foreach (array_keys(Variables::Definitions) as $Ident) {
            $Counts[$Ident] = $this->TileVariable($Ident);
        }
        return [
            'counts'  => $Counts,
            'tracked' => $Tracked,
            'online'  => $this->Online,
            'blocked' => $this->Blocked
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
     * Kachel-Skript der Clients.
     */
    protected function GetTileScriptFile(): string
    {
        return dirname(__DIR__) . '/libs/tile/clients.js';
    }

    /**
     * Bekannte Clients per GET insight/clients (Ersatz für POST v2).
     *
     * @return array|null Antwort der IO, null wenn auch diese Abfrage nicht unterstützt wird (-1600)
     */
    private function RequestKnownClients(string $SiteId): ?array
    {
        if ($this->KnownUnsupported) {
            return null;
        }
        $Response = $this->RequestToIOSilent(HTTP::GET, 'sites/' . $SiteId . '/' . Api::KnownClients . '?page=1&pageSize=' . self::PageSize);
        if (\Omada\Api\Protocol::IsUnsupported($Response)) {
            $this->KnownUnsupported = true;
            $this->SendDebug('Known clients', $Response[Flow::Error], 0);
            return null;
        }
        return $Response;
    }

    /**
     * Clients für das Formular, wenn der Controller POST v2 nicht kennt: Online-Clients plus
     * bekannte Clients aus insight/clients (falls verfügbar, sonst nur online).
     *
     * @return array [Liste im Format von POST v2, nur Online-Clients?, Fehlertext]
     */
    private function KnownClientsFallback(string $SiteId): array
    {
        $Online = $this->RequestToIOSilent(HTTP::GET, 'sites/' . $SiteId . '/' . Api::Clients . '?page=1&pageSize=' . self::PageSize);
        if (array_key_exists(Flow::Error, $Online)) {
            return [[], false, $Online[Flow::Error]];
        }
        $Known = $this->RequestKnownClients($SiteId);
        if (($Known !== null) && array_key_exists(Flow::Error, $Known)) {
            // Online-Clients sind da; Fehler der Zusatzabfrage nur im Debug.
            $this->SendDebug('Known clients', $Known[Flow::Error], 0);
            $Known = null;
        }
        $Merged = Presence::MergeKnown($Online[Flow::Result]['data'] ?? [], $Known[Flow::Result]['data'] ?? []);
        return [$Merged, $Known === null, ''];
    }

    /**
     * Legt die Anwesenheitsvariablen der überwachten Clients an und entfernt die der übrigen.
     * Das Formular weist darauf hin, dass das Entfernen des Hakens die Variable löscht.
     */
    private function MaintainPresenceVariables(): void
    {
        $Tracked = Presence::TrackedClients($this->ReadPropertyString(Property::Tracked));
        $Presentation = Presence::Presentation($this->Translate('Absent'), $this->Translate('Present'));
        $Position = Presence::Position;
        $Idents = [];
        foreach ($Tracked as $Mac => $Name) {
            $Ident = Presence::Ident($Mac);
            $Idents[] = $Ident;
            $this->RegisterVariableBoolean($Ident, $Name, $Presentation, $Position++);
        }
        // Details je Client (Option): verbunden mit, Signal, online seit
        $Details = $this->ReadPropertyBoolean(Property::ClientDetails);
        $Position = ClientDetails::Position;
        foreach ($Details ? $Tracked : [] as $Mac => $Name) {
            [$Connection, $Signal, $Since] = ClientDetails::Idents($Mac);
            $Idents[] = $Connection;
            $Idents[] = $Signal;
            $Idents[] = $Since;
            $this->RegisterVariableString($Connection, sprintf($this->Translate('%s: connected to'), $Name), ['PRESENTATION' => \Omada\Presentation::ValuePresentation, 'ICON' => 'network-wired'], $Position);
            $Position += 3;
            // Signal und online seit entstehen erst mit dem ersten Wert (WriteDetails), sonst stünde dort 0
        }
        // Unvollständige Liste (Zeilen ohne MAC): Variablen nicht löschen, der Nutzer verlöre sonst alle.
        if (!Presence::IsComplete($this->ReadPropertyString(Property::Tracked))) {
            $this->SendDebug('Presence', 'List contains rows without MAC address, no variables deleted', 0);
            return;
        }
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $ChildId) {
            $Ident = IPS_GetObject($ChildId)['ObjectIdent'];
            if ((str_starts_with($Ident, Presence::IdentPrefix) || ClientDetails::IsDetailIdent($Ident)) && !in_array($Ident, $Idents, true)) {
                $this->UnregisterVariable($Ident);
            }
        }
    }

    /**
     * Schreibt die Details der überwachten Clients; abwesende Clients zeigen „Offline“, Signal und Startzeit behalten ihren Wert.
     *
     * @param array $Details Ergebnis von ClientDetails::Values (nur Clients, die online sind)
     * @param array $Tracked alle überwachten Clients (MAC => Name)
     */
    private function WriteDetails(array $Details, array $Tracked): void
    {
        $Position = ClientDetails::Position;
        foreach ($Tracked as $Mac => $Name) {
            [$Connection, $Signal, $Since] = ClientDetails::Idents($Mac);
            $Base = $Position;
            $Position += 3;
            if (!$this->FindIDForIdent($Connection)) {
                continue;
            }
            if (!isset($Details[$Mac])) {
                $this->SetValue($Connection, $this->Translate('Offline'));
                continue;
            }
            $this->SetValue($Connection, ClientDetails::ConnectionText($Details[$Mac], $this->Translate('Port %d')));
            if ($Details[$Mac]['rssi'] !== null) {
                $this->RegisterVariableInteger($Signal, sprintf($this->Translate('%s: signal'), $Name), ['PRESENTATION' => \Omada\Presentation::ValuePresentation, 'ICON' => 'wifi', 'SUFFIX' => ' dBm'], $Base + 1);
                $this->SetValue($Signal, $Details[$Mac]['rssi']);
            }
            $New = $Details[$Mac]['since'];
            if ($New !== null) {
                $this->RegisterVariableInteger($Since, sprintf($this->Translate('%s: online since'), $Name), ['PRESENTATION' => \Omada\Presentation::DateTime, 'DATE' => 1, 'MONTH_TEXT' => false, 'DAY_OF_THE_WEEK' => false, 'TIME' => 1], $Base + 2);
                if (abs($this->GetValue($Since) - $New) >= ClientDetails::SinceTolerance) {
                    $this->SetValue($Since, $New);
                }
            }
        }
    }

    /**
     * Schreibt die Anwesenheit, wenn die Variable existiert.
     */
    private function SetPresence(string $Mac, bool $Present): void
    {
        $Ident = Presence::Ident($Mac);
        if ($this->FindIDForIdent($Ident)) {
            $this->SetValue($Ident, $Present);
        }
    }

    /**
     * Befehl für einen Client; danach gesperrte Clients neu lesen.
     *
     * @param string $Path Pfad mit %s für die MAC (Api::Block usw.)
     */
    private function ClientCommand(string $Path, string $Mac): bool
    {
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        if ($SiteId === '') {
            echo $this->Translate('Site ID is required.') . PHP_EOL;
            return false;
        }
        $Mac = Presence::NormalizeMac($Mac);
        if ($Mac === '') {
            echo $this->Translate('Invalid MAC address.') . PHP_EOL;
            return false;
        }
        if ($this->RequestToIO(HTTP::POST, 'sites/' . $SiteId . '/' . sprintf($Path, $Mac)) === false) {
            return false;
        }
        if ($Path !== Api::Reconnect) {
            $this->UpdateBlockedClients();
        }
        return true;
    }
}
