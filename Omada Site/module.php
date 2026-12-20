<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaSite {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaSite {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaSite {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/ParentIOHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';
require_once dirname(__DIR__) . '/libs/OmadaTile.php';

use Omada\Flow;
use Omada\HTTP;
use Omada\Site\Api;
use Omada\Site\Property;
use Omada\Site\SiteData;
use Omada\Site\Timer;
use Omada\Site\Variables;

/**
 * Instanz für eine Site des Omada Controllers.
 * Übersicht (Geräte, freie Ports, PoE), Alarme der letzten 24 h, letztes Ereignis aus dem Syslog
 * und Schalter je SSID. Kachel mit Topologie, SSID-Schaltern und letztem Alarm.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 *
 * @property array $Names MAC => Name der Geräte und Clients (für lesbare Texte)
 * @property array $Devices MAC => Name, Typ, Modell, Status aus der Geräteliste (SiteData::DeviceInfo)
 * @property array $Topology Topologie für die Kachel (SiteData::Topology)
 * @property array $AlertList Alarme für die Kachel ['open' => ungelöst, 'recent' => gelöst der letzten 24 h]
 * @property int $TopologyRefresh Zeitpunkt des zuletzt angeforderten Neuaufbaus der Topologie
 * @property int $HealthTime Zeitpunkt der letzten Health-Abfrage
 * @property array $Unsupported Abfragen (Schlüssel aus SiteRequests), die der Controller nicht kennt (-1600)
 * @property int $ParentID ID der verbundenen Omada IO (ParentIOHelper)
 */
class OmadaSite extends IPSModuleStrict
{
    use \Omada\FindIdent;
    use \OmadaSite\BufferHelper;
    use \OmadaSite\DebugHelper;
    use \OmadaSite\InstanceStatus {
        \OmadaSite\InstanceStatus::MessageSink as IOMessageSink;
        \OmadaSite\InstanceStatus::RequestAction as IORequestAction;
    }
    use \Omada\RequestToIO;
    use \Omada\VariableWriter;
    use \Omada\Tile;

    /** Texte des Kachel-Skripts (libs/tile/topology.js). */
    private const TileTexts = [
        '%d clients', 'Ch.', 'Port %d', 'Devices connected', 'No topology data yet', 'Switch off %s?', 'Switch on %s?',
        'Alerts', 'Unresolved', 'Resolved (last 24 h)', 'No unresolved alerts', 'No resolved alerts in the last 24 h',
        'Not in the topology', 'Disconnected', 'Connected', 'Pending', 'Heartbeat missed', 'Isolated', 'Rebooting', 'Upgrading', 'Provisioning', 'Health', 'Devices'];

    /** Seitengröße der SSID-Liste (Maximum der API). */
    private const SsidPageSize = 100;

    /**
     * Abfragen mit api-version v2, die ältere Controller nicht kennen (-1600, Testdaten guwen 2026-12-20).
     * Sie werden dann übersprungen (nur Debug), die übrigen Abfragen laufen weiter.
     */
    private const OptionalRequests = ['ssids', 'topology'];

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyString(Property::SiteId, '');
        $this->RegisterPropertyInteger(Property::Interval, 60);
        $this->RegisterTimer(Timer::Update, 0, 'OMADA_UpdateSite($_IPS["TARGET"]);');
        $this->Names = [];
        $this->Devices = [];
        $this->Topology = [];
        $this->AlertList = [];
        $this->TopologyRefresh = 0;
        $this->HealthTime = 0;
        $this->Unsupported = [];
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
        $this->Names = [];
        $this->Devices = [];
        $this->Topology = [];
        $this->AlertList = [];
        $this->TopologyRefresh = 0;
        $this->HealthTime = 0;
        // Nach Änderungen (z.B. Controller aktualisiert) alle Abfragen erneut versuchen.
        $this->Unsupported = [];
        $this->RegisterTile();
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        $this->SetSummary($SiteId);
        if ($SiteId === '') {
            $this->SetReceiveDataFilter('.*"Type":"__none__".*');
            $this->SetTimerInterval(Timer::Update, 0);
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        // Nur Daten der eigenen Site von der IO empfangen.
        $this->SetReceiveDataFilter('.*"' . Flow::SiteId . '":"' . preg_quote($SiteId, '/') . '".*');
        $this->SetStatus(IS_ACTIVE);
        // Zyklische Abfrage nur bei aktiver Omada IO; sonst startet sie IOChangeState.
        $this->SetTimerInterval(Timer::Update, $this->HasActiveParent() ? Timer::EventDelay : 0);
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
     * Geräte-/Client-Liste (für Namen) und Ereignisse aus dem Syslog.
     */
    public function ReceiveData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        switch ($Data[Flow::Type] ?? '') {
            case Flow::TypeDevices:
                $this->Devices = SiteData::DeviceInfo($Data[Flow::Data] ?? []);
                // Zustand der Geräte in der Topologie sofort nachführen (Topologie selbst kommt mit dem Site-Abruf).
                $Topology = $this->Topology;
                if (isset($Topology['nodes'])) {
                    $this->Topology = SiteData::MergeDevices($Topology, $this->BufferArray('Devices'));
                    $this->PushTile();
                }
                $this->Names = array_merge($this->BufferArray('Names'), SiteData::Names($Data[Flow::Data] ?? []));
                break;
            case Flow::TypeClients:
                $this->Names = array_merge($this->BufferArray('Names'), SiteData::Names($Data[Flow::Data] ?? []));
                break;
            case Flow::TypeEvent:
                $this->WriteValues(SiteData::EventValues($Data[Flow::Data] ?? [], $this->BufferArray('Names')));
                $this->PushTile();
                // Übersicht kurz nach dem Ereignis aktualisieren.
                $this->StartUpdateTimer();
                break;
        }
        return '';
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        if ($this->IORequestAction($Ident, $Value)) {
            return;
        }
        if ($this->ProcessTileAction($Ident, $Value)) {
            return;
        }
        if (preg_match('/^' . sprintf(Variables::Ssid, '([0-9a-zA-Z]+)') . '$/', $Ident, $Match)) {
            $this->SetSsidEnabled($Match[1], (bool) $Value);
            return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    public function UpdateSite(): bool
    {
        // Ohne aktive Omada IO keine zyklische Abfrage; ein Aufruf von Hand meldet den Fehler weiterhin.
        $this->SetTimerInterval(Timer::Update, $this->HasActiveParent() ? $this->ReadPropertyInteger(Property::Interval) * 1000 : 0);
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        if ($SiteId === '') {
            echo $this->Translate('Site ID is required.') . PHP_EOL;
            return false;
        }
        $Base = 'sites/' . $SiteId . '/';
        $Paths = $this->SiteRequests($Base);
        $Requests = [
            'overview'   => [...$Paths['overview'], fn ($Result) => SiteData::OverviewValues($Result)],
            // Ungelöste Alarme zuerst: ihre IDs werden aus der 24-h-Liste herausgenommen.
            'alertsOpen' => [...$Paths['alertsOpen'], function ($Result)
            {
                $this->AlertList = ['open' => SiteData::AlertList($Result['data'] ?? [], $this->BufferArray('Names')), 'recent' => []];
                return SiteData::UnresolvedValues($Result);
            }],
            'alerts'     => [...$Paths['alerts'], function ($Result)
            {
                $List = $this->BufferArray('AlertList');
                $List['recent'] = SiteData::AlertList($Result['data'] ?? [], $this->BufferArray('Names'), array_column($List['open'] ?? [], 'id'));
                $this->AlertList = $List;
                return SiteData::AlertValues($Result, $this->BufferArray('Names'));
            }],
            'ssids'      => [...$Paths['ssids'], fn ($Result) => SiteData::SsidValues($Result['data'] ?? [])],
            'topology'   => [...$Paths['topology'], function ($Result) use ($Base)
            {
                $this->Topology = SiteData::MergeDevices(SiteData::Topology($Result, []), $this->BufferArray('Devices'));
                $this->RefreshTopologyIfIncomplete($Base, $Result);
                return [];
            }]
        ];
        foreach ($Requests as $Label => [$Method, $Path, $ApiVersion, $Convert]) {
            if (in_array($Label, $this->BufferArray('Unsupported'), true)) {
                $this->SendDebug('Skipped', $Label . ': not supported by the controller (' . \Omada\Api\Protocol::UnsupportedPath . ')', 0);
                continue;
            }
            $Response = $this->RequestToIOSilent($Method, $Path, null, $ApiVersion);
            if (in_array($Label, self::OptionalRequests, true) && \Omada\Api\Protocol::IsUnsupported($Response)) {
                // Ältere Controller kennen die Abfrage nicht: merken, künftig überspringen, nur Debug.
                $this->Unsupported = array_merge($this->BufferArray('Unsupported'), [$Label]);
                $this->SendDebug('Unsupported', $Label . ': ' . $Response[Flow::Error], 0);
                continue;
            }
            if (array_key_exists(Flow::Error, $Response)) {
                $this->SendDebug('Error', $Path . ': ' . $Response[Flow::Error], 0);
                echo $Response[Flow::Error] . PHP_EOL;
                $this->PushTile();
                return false;
            }
            $this->WriteValues($Convert(is_array($Response[Flow::Result]) ? $Response[Flow::Result] : []));
        }
        $this->UpdateHealth($Base);
        $this->PushTile();
        return true;
    }

    /**
     * Sammelt die Rohdaten aller Abfragen der Site (anonymisiert) für die Fehlersuche.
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
        $Base = 'sites/' . $SiteId . '/';
        $Data = ['module' => static::class, 'created' => date('c'), 'symcon' => IPS_GetKernelVersion() . ' (' . IPS_GetKernelPlatform() . ')'];
        $Requests = $this->SiteRequests($Base);
        $Requests['health'] = [HTTP::POST, $Base . Api::ReportCards, '', $this->HealthBody()];
        foreach ($Requests as $Label => $Request) {
            [$Method, $Path, $ApiVersion] = $Request;
            $Response = $this->RequestToIOSilent($Method, $Path, $Request[3] ?? null, $ApiVersion);
            $Data[$Label] = array_key_exists(Flow::Error, $Response) ? ['error' => $Response[Flow::Error]] : ($Response[Flow::Result] ?? null);
        }
        $Map = [];
        return 'data:application/json;base64,' . base64_encode((string) json_encode(\Omada\Api\Protocol::Anonymize($Data, $Map), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Schaltet eine SSID der Site ein oder aus.
     *
     * @param string $SsidId ID der SSID (siehe Ident der Variable bzw. SSID-Liste)
     */
    public function SetSsidEnabled(string $SsidId, bool $Enable): bool
    {
        $SiteId = $this->ReadPropertyString(Property::SiteId);
        if ($SiteId === '') {
            echo $this->Translate('Site ID is required.') . PHP_EOL;
            return false;
        }
        if (!preg_match('/^[0-9a-zA-Z]+$/', $SsidId)) {
            echo $this->Translate('Invalid SSID ID.') . PHP_EOL;
            return false;
        }
        $Path = 'sites/' . $SiteId . '/' . sprintf(Api::SsidEnable, $SsidId);
        if ($this->RequestToIO(HTTP::PATCH, $Path, ['ssidEnable' => $Enable]) === false) {
            return false;
        }
        $Ident = sprintf(Variables::Ssid, $SsidId);
        if ($this->FindIDForIdent($Ident)) {
            $this->SetValue($Ident, $Enable);
        }
        $this->PushTile();
        return true;
    }

    /**
     * Statuswechsel der Omada IO: zyklische Abfrage nur bei aktiver IO.
     */
    protected function IOChangeState(int $State): void
    {
        if ($State === IS_ACTIVE) {
            $this->StartUpdateTimer();
        } else {
            $this->SetTimerInterval(Timer::Update, 0);
        }
    }

    /**
     * Definitionstabelle der Site-Variablen (für VariableWriter).
     */
    protected function VariableDefinitions(): array
    {
        return Variables::Definitions;
    }
    /**
     * Daten der Kachel: Topologie, Kennzahlen, SSID-Schalter, letzter Alarm und letztes Ereignis.
     */
    protected function GetTileData(): array
    {
        $Ssids = [];
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $ChildId) {
            $Object = IPS_GetObject($ChildId);
            if (str_starts_with($Object['ObjectIdent'], 'Ssid')) {
                $Ssids[$Object['ObjectPosition'] * 100000 + $ChildId] = $this->TileVariable($Object['ObjectIdent']);
            }
        }
        ksort($Ssids);
        return [
            'topology'   => $this->Topology,
            'alerts'     => $this->TileVariable(Variables::Alerts),
            'alertsOpen' => $this->TileVariable(Variables::AlertsUnresolved),
            'health'     => array_values(array_filter(array_map(fn ($Ident) => $this->TileVariable($Ident), [Variables::HealthSite, Variables::HealthDevices, Variables::HealthClients, Variables::HealthWifi, Variables::HealthWan]))),
            'alertList'  => $this->AlertList,
            'lastAlert'  => $this->TileVariable(Variables::LastAlert),
            'lastEvent'  => $this->TileVariable(Variables::LastEvent),
            'ssids'      => array_values(array_filter($Ssids))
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
     * Kachel-Skript der Site.
     */
    protected function GetTileScriptFile(): string
    {
        return dirname(__DIR__) . '/libs/tile/topology.js';
    }

    /**
     * Startet die Abfrage der Site in Kürze, wenn die Site konfiguriert ist.
     */
    private function StartUpdateTimer(): void
    {
        if ($this->ReadPropertyString(Property::SiteId) !== '') {
            $this->SetTimerInterval(Timer::Update, Timer::EventDelay);
        }
    }

    /**
     * Abfragen der Site je Bezeichnung: [Methode, Pfad, API-Version].
     */
    private function SiteRequests(string $Base): array
    {
        $Now = time();
        return [
            'overview'   => [HTTP::GET, $Base . Api::Overview, ''],
            'alertsOpen' => [HTTP::GET, $Base . Api::Alerts . '?page=1&pageSize=' . Api::AlertListSize . '&filters.resolved=false&filters.timeStart=' . (($Now - Api::UnresolvedPeriod) * 1000) . '&filters.timeEnd=' . ($Now * 1000), ''],
            'alerts'     => [HTTP::GET, $Base . Api::Alerts . '?page=1&pageSize=' . Api::AlertListSize . '&filters.timeStart=' . (($Now - Api::AlertPeriod) * 1000) . '&filters.timeEnd=' . ($Now * 1000), ''],
            'ssids'      => [HTTP::GET, $Base . Api::Ssids . '?page=1&pageSize=' . self::SsidPageSize, 'v2'],
            'topology'   => [HTTP::GET, $Base . Api::Topology, 'v2']
        ];
    }

    /**
     * Anfrage des Berichts mit dem Gesundheitsfaktor (letzte 24 h).
     */
    private function HealthBody(): array
    {
        return [
            'start' => time() - Api::HealthPeriod,
            'end'   => time(),
            'cards' => [['type' => 'overviewSummary']]
        ];
    }

    /**
     * Gesundheitsfaktoren der Site (höchstens alle 5 Minuten, optionale Zusatzabfrage: Fehler nur im Debug).
     */
    private function UpdateHealth(string $Base): void
    {
        if ((time() - (int) $this->HealthTime) < Api::HealthInterval) {
            return;
        }
        $this->HealthTime = time();
        $Response = $this->RequestToIOSilent(HTTP::POST, $Base . Api::ReportCards, $this->HealthBody());
        if (!isset($Response[Flow::Result]) || !is_array($Response[Flow::Result])) {
            $this->SendDebug('Health', $Response[Flow::Error] ?? 'no data', 0);
            return;
        }
        $this->WriteValues(SiteData::HealthValues($Response[Flow::Result]));
    }

    /**
     * Liest Übersicht, Alarme, SSIDs und Topologie der Site.
     * Fehler werden bei jedem Aufruf gemeldet (auch aus dem Timer: Log = Hinweis für den Nutzer).
     *
     * @return bool true, wenn alle Abfragen erfolgreich waren
     */
    /**
     * Fordert beim Controller den Neuaufbau der Topologie an, wenn Kanten fehlen (höchstens alle 5 Minuten).
     * Der Controller ergänzt fehlende Kanten sonst erst, wenn jemand die Topologie in seiner Oberfläche öffnet.
     * Fehler nur im Debug (optionale Zusatzabfrage).
     */
    private function RefreshTopologyIfIncomplete(string $Base, array $Result): void
    {
        if (!SiteData::HasMissingUplink($Result) || ((time() - $this->TopologyRefresh) < Api::TopologyRefreshInterval)) {
            return;
        }
        $this->TopologyRefresh = time();
        $Response = $this->RequestToIOSilent(HTTP::POST, $Base . Api::Topology, null, 'v2');
        if (array_key_exists(Flow::Error, $Response)) {
            $this->SendDebug('Topology refresh', $Response[Flow::Error], 0);
            return;
        }
        $this->SendDebug('Topology refresh', 'requested', 0);
        $this->SetTimerInterval(Timer::Update, Timer::TopologyRefreshDelay);
    }

    /**
     * Liest einen Puffer als Liste. Während eines Modul-Reloads kann ein Timer laufen, bevor der Puffer gesetzt ist (dann false).
     */
    private function BufferArray(string $Name): array
    {
        $Value = $this->{$Name};
        return is_array($Value) ? $Value : [];
    }
}
