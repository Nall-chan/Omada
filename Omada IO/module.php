<?php

declare(strict_types=1);

eval('declare(strict_types=1);namespace OmadaIO {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/BufferHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaIO {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/DebugHelper.php') . '}');
eval('declare(strict_types=1);namespace OmadaIO {?>' . file_get_contents(dirname(__DIR__) . '/libs/helper/SemaphoreHelper.php') . '}');

require_once dirname(__DIR__) . '/libs/OmadaLib.php';

use Omada\Api\ApiException;
use Omada\Api\AuthException;
use Omada\Api\ConnectionException;
use Omada\Api\Protocol;
use Omada\Flow;
use Omada\HTTP;
use Omada\IO\Attribute;
use Omada\IO\AuthMode;
use Omada\IO\Locks;
use Omada\IO\Property;
use Omada\IO\Syslog;
use Omada\IO\Timer;
use Omada\IO\Webhook;

/**
 * IO-Instanz: Anmeldung am Omada Controller (Open API), Weiterleitung der Anfragen
 * der Kind-Instanzen und zyklische Abfrage von Sites, Geräten und Clients.
 *
 * @method bool SendDebug(string $Message, mixed $Data, int $Format)
 * @method bool lock(string $ident)
 * @method void unlock(string $ident)
 *
 * @property string $Host              Adresse des Controllers, leer wenn Instanz nicht aktiv
 * @property string $OmadaId           verwendete Omada-ID (Eigenschaft oder automatisch ermittelt)
 * @property string $ControllerVersion Version des Controllers laut /api/info
 * @property array  $SiteMap           Name => siteId aus dem letzten Abfragezyklus (Zuordnung der Webhooks)
 * @property string $ControllerIP      IP-Adresse des Controllers (Absenderprüfung Syslog)
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */
class OmadaIO extends IPSModuleStrict
{
    use \OmadaIO\BufferHelper;
    use \OmadaIO\DebugHelper;
    use \OmadaIO\Semaphore;

    public const IS_NotReachable = IS_EBASE + 1;
    public const IS_Unauthorized = IS_EBASE + 2;
    public const IS_ConfigIncomplete = IS_EBASE + 3;
    public const IS_ConnectionLost = IS_EBASE + 5;

    /** Sekunden vor Ablauf, ab denen das Access Token erneuert wird. */
    private const TokenRenewBefore = 300;

    /** Zeitlimit einer Anfrage in Millisekunden. */
    private const RequestTimeout = 10000;

    /** Maximale Seitengröße der Listen (Sites, Geräte, Clients). */
    private const PageSize = 1000;

    /** Mindestabstand der Verbindungsversuche nach einem Fehler in Sekunden. */
    private const ReconnectInterval = 60;

    /** Maximale Länge einer Antwort im Debug (große Listen werden gekürzt). */
    private const DebugResponseLength = 2000;

    /**
     * Interne Funktion des SDK.
     */
    public function Create(): void
    {
        //Never delete this line!
        parent::Create();
        $this->RegisterPropertyBoolean(Property::Open, false);
        $this->RegisterPropertyString(Property::Host, '');
        $this->RegisterPropertyString(Property::OmadaId, '');
        $this->RegisterPropertyInteger(Property::AuthMode, AuthMode::ClientCredentials);
        $this->RegisterPropertyString(Property::ClientId, '');
        $this->RegisterPropertyString(Property::ClientSecret, '');
        $this->RegisterPropertyString(Property::ApiKey, '');
        $this->RegisterPropertyBoolean(Property::VerifySSL, false);
        $this->RegisterPropertyInteger(Property::Interval, 30);
        $this->RegisterPropertyBoolean(Property::Webhook, false);
        $this->RegisterPropertyString(Property::WebhookHost, '');
        $this->RegisterPropertyString(Property::WebhookSecret, '');
        $this->RegisterAttributeString(Attribute::AccessToken, '');
        $this->RegisterAttributeString(Attribute::RefreshToken, '');
        $this->RegisterAttributeInteger(Attribute::TokenExpires, 0);
        $this->RegisterAttributeString(Attribute::WebhookSecret, '');
        $this->RegisterAttributeString(Attribute::WebhookId, '');
        $this->RegisterTimer(Timer::Poll, 0, 'IPS_RequestAction($_IPS["TARGET"], "' . Timer::Poll . '", true);');
        // Hook ist flüchtig und wird bei jedem Start neu registriert; ohne aktivierten Webhook antwortet er mit 404.
        $this->RegisterHook(Webhook::HookPrefix . $this->InstanceID);
        $this->Host = '';
        $this->OmadaId = '';
        $this->ControllerVersion = '';
        $this->SiteMap = [];
        $this->ControllerIP = '';
    }

    /**
     * Interne Funktion des SDK.
     */
    public function ApplyChanges(): void
    {
        //Never delete this line!
        parent::ApplyChanges();
        $this->Host = '';
        $this->OmadaId = '';
        $this->ControllerVersion = '';
        $this->SiteMap = [];
        $this->ControllerIP = '';
        $this->SetTimerInterval(Timer::Poll, 0);
        $this->ClearToken();
        if ($this->ReadAttributeString(Attribute::WebhookSecret) === '') {
            $this->WriteAttributeString(Attribute::WebhookSecret, bin2hex(random_bytes(16)));
        }

        if (!$this->ReadPropertyBoolean(Property::Open)) {
            $this->SetSummary('');
            $this->SetStatus(IS_INACTIVE);
            return;
        }
        $Host = Protocol::NormalizeHost($this->ReadPropertyString(Property::Host));
        $this->SetSummary($Host);
        if (!$this->IsConfigComplete($Host)) {
            $this->SetStatus(self::IS_ConfigIncomplete);
            return;
        }
        $this->Host = $Host;
        $this->ControllerIP = gethostbyname((string) parse_url($Host, PHP_URL_HOST));
        $this->Connect(true);
    }

    /**
     * Interne Funktion des SDK.
     * Formular abhängig von der Anmeldeart anpassen und Controller-Daten anzeigen.
     */
    public function GetConfigurationForm(): string
    {
        $Form = json_decode(file_get_contents(__DIR__ . '/form.json'), true);
        $ApiKeyMode = $this->ReadPropertyInteger(Property::AuthMode) === AuthMode::ApiKey;
        $this->SetFormVisibility($Form['elements'], $ApiKeyMode);
        foreach ($Form['actions'] as &$Action) {
            switch ($Action['name'] ?? '') {
                case 'ControllerInfo':
                    if ($this->ControllerVersion !== '') {
                        $Action['caption'] = sprintf($this->Translate('Controller version: %s, Omada ID: %s'), $this->ControllerVersion, $this->OmadaId);
                        $Action['visible'] = true;
                    }
                    break;
                case 'SyslogPanel':
                    $Port = $this->SyslogPort();
                    $Action['items'][1]['caption'] = $Port > 0
                        ? sprintf($this->Translate('Syslog target: %s port %d'), $this->LocalAddress(), $Port)
                        : $this->Translate('Syslog needs an open UDP socket as parent.');
                    break;
                case 'WebhookPanel':
                    $Action['visible'] = $this->ReadPropertyBoolean(Property::Webhook);
                    $Action['items'][0]['caption'] = sprintf($this->Translate('Webhook address: %s'), $this->WebhookUrl());
                    $Action['items'][1]['caption'] = $this->ReadAttributeString(Attribute::WebhookId) !== ''
                        ? $this->Translate('Webhook is set up on the controller.')
                        : $this->Translate('Webhook is not set up on the controller yet.');
                    break;
            }
        }
        return json_encode($Form);
    }

    /**
     * Interne Funktion des SDK.
     * Nimmt die Anfragen der Kind-Instanzen entgegen.
     *
     * @return string JSON mit 'Result' oder 'Error' (übersetzte Fehlermeldung)
     */
    public function ForwardData(string $JSONString): string
    {
        $Data = json_decode($JSONString, true);
        $Method = strtoupper((string) ($Data[Flow::Method] ?? ''));
        $Path = (string) ($Data[Flow::Path] ?? '');
        $Body = $Data[Flow::Body] ?? null;
        $ApiVersion = (string) ($Data[Flow::ApiVersion] ?? '');
        if (!in_array($Method, HTTP::All, true) || ($Path === '') || (!is_null($Body) && !is_array($Body))) {
            return json_encode([Flow::Error => $this->Translate('Invalid request.')]);
        }
        try {
            $Result = $this->Request($Method, $Path, $Body, $ApiVersion);
        } catch (\Exception $e) {
            return json_encode([Flow::Error => $this->ErrorMessage($e)]);
        }
        return json_encode([Flow::Result => $Result]);
    }

    /**
     * Interne Funktion des SDK.
     */
    public function RequestAction(string $Ident, mixed $Value): void
    {
        switch ($Ident) {
            case Timer::Poll:
                $this->Poll();
                return;
            case Property::AuthMode:
                $ApiKeyMode = ((int) $Value) === AuthMode::ApiKey;
                $this->UpdateFormField(Property::ClientId, 'visible', !$ApiKeyMode);
                $this->UpdateFormField(Property::ClientSecret, 'visible', !$ApiKeyMode);
                $this->UpdateFormField(Property::ApiKey, 'visible', $ApiKeyMode);
                return;
        }
        echo $this->Translate('Invalid Ident') . PHP_EOL;
    }

    /**
     * TEMPORÄR (nur für Live-Tests der API, vor Veröffentlichung entfernen).
     * Führt eine lesende GET-Anfrage relativ zu /openapi/v1/{omadacId}/ aus.
     *
     * @param string $Path       Pfad ohne führenden Slash, inkl. Query (z.B. 'sites?page=1&pageSize=10')
     * @param string $ApiVersion Wert für den Header 'api-version' (z.B. 'v2'), leer = ohne Header
     */
    public function RawGet(string $Path, string $ApiVersion): string|false
    {
        try {
            return (string) json_encode($this->Request(HTTP::GET, $Path, null, $ApiVersion));
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
    }

    /**
     * TEMPORÄR (nur für Live-Tests der API, vor Veröffentlichung entfernen).
     * Beliebige Anfrage relativ zu /openapi/v1/{omadacId}/.
     *
     * @param string $Method     GET, POST, PUT, PATCH oder DELETE
     * @param string $Path       Pfad inkl. Query
     * @param string $ApiVersion Header 'api-version', leer = ohne
     * @param string $Body       JSON-Body, leer = ohne
     */
    public function RawRequest(string $Method, string $Path, string $ApiVersion, string $Body): string|false
    {
        try {
            $Data = $Body === '' ? null : json_decode($Body, true);
            return (string) json_encode($this->Request(strtoupper($Method), $Path, $Data, $ApiVersion));
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
    }

    /**
     * Richtet den Webhook am Controller ein (oder aktualisiert ihn) und aktiviert ihn für alle Sites.
     * Für die Log-Keys aus \Omada\IO\Webhook werden Log und Webhook aktiviert, E-Mail-Einstellungen bleiben.
     * Abschließend sendet der Controller eine Testnachricht.
     *
     * @return string|false Ergebnistext für das Formular, false bei Fehler
     */
    public function SetupWebhook(): string|false
    {
        if (!$this->ReadPropertyBoolean(Property::Webhook)) {
            echo $this->Translate('Enable the webhook and apply the changes first.') . PHP_EOL;
            return false;
        }
        try {
            $Url = $this->WebhookUrl();
            $Config = [
                'urlList'       => [$Url],
                'retryPolicy'   => 1,
                'shardedSecret' => $this->WebhookSecret(),
                'template'      => 0
            ];
            $WebhookId = $this->FindWebhookId($Url);
            if ($WebhookId === '') {
                // Anlegen mit öffentlichem Platzhalter, da der Controller beim Anlegen keine LAN-Adressen akzeptiert.
                $this->Request(HTTP::POST, 'webhook/settings', array_merge($Config, [
                    'name'    => 'Symcon-' . $this->InstanceID,
                    'urlList' => [Webhook::PlaceholderUrl]
                ]));
                // Die Antwort enthält keine ID, daher erneut suchen.
                $WebhookId = $this->FindWebhookId(Webhook::PlaceholderUrl);
                if ($WebhookId === '') {
                    throw new ApiException('Webhook was created but could not be found.');
                }
                try {
                    $this->Request(HTTP::PATCH, 'webhook/settings/' . $WebhookId, $Config);
                } catch (\Exception $e) {
                    // Platzhalter nicht stehen lassen.
                    $this->Request(HTTP::DELETE, 'webhook/settings/' . $WebhookId);
                    if ($e->getCode() === Webhook::LanAddressRejected) {
                        throw new ApiException(sprintf($this->Translate('The controller does not accept LAN addresses via the API. Create the webhook in the controller (Global > Settings > Platform Integration > Webhooks, template Omada v1) with the address %s, enter its secret here and try again.'), $Url));
                    }
                    throw $e;
                }
            } else {
                try {
                    $this->Request(HTTP::PATCH, 'webhook/settings/' . $WebhookId, $Config);
                } catch (ApiException $e) {
                    // Im Controller angelegter Webhook mit LAN-Adresse: unverändert übernehmen, Secret kommt aus der Eigenschaft.
                    if ($e->getCode() !== Webhook::LanAddressRejected) {
                        throw $e;
                    }
                    if ($this->ReadPropertyString(Property::WebhookSecret) === '') {
                        throw new ApiException($this->Translate('The webhook exists on the controller but cannot be changed via the API. Enter its secret here, apply the changes and try again.'));
                    }
                    $this->SendDebug('Webhook', 'adopted without change: ' . $WebhookId, 0);
                }
            }
            $this->WriteAttributeString(Attribute::WebhookId, $WebhookId);

            $Sites = $this->RequestAllPages('sites');
            foreach ($Sites as $Site) {
                $Path = 'sites/' . $Site['siteId'] . '/site/log-notification';
                $Current = $this->Request(HTTP::GET, $Path, null, 'v2');
                // Vollständige Einstellung zurücksenden, nur Webhook und ausgewählte Keys geändert.
                $this->Request(HTTP::PATCH, $Path, [
                    'webhookConfig'      => ['webhookEnable' => true, 'webhookId' => $WebhookId],
                    'alertNotifications' => Protocol::EnableWebhookNotifications($Current['alertNotifications'] ?? [], Webhook::AlertKeys),
                    'eventNotifications' => Protocol::EnableWebhookNotifications($Current['eventNotifications'] ?? [], Webhook::EventKeys),
                    'alertEmailSetting'  => $Current['alertEmailSetting'] ?? new \stdClass(),
                    'eventEmailSetting'  => $Current['eventEmailSetting'] ?? new \stdClass()
                ], 'v2');
            }
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
        $this->UpdateFormField('WebhookState', 'caption', $this->Translate('Webhook is set up on the controller.'));
        $Message = sprintf($this->Translate('Webhook set up for %d site(s).'), count($Sites));
        // Testnachricht: erwartet die Webhook-Daten im Body. Scheitert sie, bleibt die Einrichtung trotzdem gültig.
        try {
            $this->Request(HTTP::POST, 'webhook/settings/' . $WebhookId, [
                'name'          => $this->FindWebhookName($WebhookId),
                'shardedSecret' => $this->WebhookSecret(),
                'urlList'       => [$Url],
                'template'      => 0
            ]);
            $Message .= ' ' . $this->Translate('The controller has sent a test message.');
        } catch (\Exception $e) {
            $Message .= ' ' . sprintf($this->Translate('The test message failed: %s'), $this->ErrorMessage($e));
        }
        return $Message;
    }

    /**
     * Deaktiviert den Webhook in allen Sites und löscht ihn am Controller.
     *
     * @return string|false Ergebnistext für das Formular, false bei Fehler
     */
    public function RemoveWebhook(): string|false
    {
        try {
            $WebhookId = $this->ReadAttributeString(Attribute::WebhookId);
            if ($WebhookId === '') {
                $WebhookId = $this->FindWebhookId($this->WebhookUrl());
            }
            if ($WebhookId !== '') {
                foreach ($this->RequestAllPages('sites') as $Site) {
                    $Path = 'sites/' . $Site['siteId'] . '/site/log-notification';
                    $Current = $this->Request(HTTP::GET, $Path, null, 'v2');
                    // Nur abschalten, wenn die Site unseren Webhook nutzt.
                    if (($Current['webhookConfig']['webhookId'] ?? '') === $WebhookId) {
                        $this->Request(HTTP::PATCH, $Path, ['webhookConfig' => ['webhookEnable' => false, 'webhookId' => $WebhookId]], 'v2');
                    }
                }
                $this->Request(HTTP::DELETE, 'webhook/settings/' . $WebhookId);
            }
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
        $this->WriteAttributeString(Attribute::WebhookId, '');
        $this->UpdateFormField('WebhookState', 'caption', $this->Translate('Webhook is not set up on the controller yet.'));
        return $this->Translate('Webhook removed from the controller.');
    }

    /**
     * Interne Funktion des SDK.
     * Syslog-Meldungen vom UDP Socket (Parent). Ausgewertet werden nur Meldungen des Controllers.
     */
    public function ReceiveData(string $JSONString): string
    {
        if ($this->Host === '') {
            return '';
        }
        $Data = json_decode($JSONString, true);
        $Sender = (string) ($Data['ClientIP'] ?? '');
        if ($Sender !== $this->ControllerIP) {
            $this->SendDebug('Syslog ignored', 'from ' . $Sender, 0);
            return '';
        }
        $Syslog = Protocol::ParseSyslog((string) hex2bin((string) ($Data['Buffer'] ?? '')));
        if (is_null($Syslog)) {
            $this->SendDebug('Syslog invalid', $Data['Buffer'] ?? '', 0);
            return '';
        }
        $this->HandleEvent(Protocol::SiteIdFromSyslogHost($Syslog['Host'], $this->SiteMap), 'Syslog', $Syslog['Message']);
        return '';
    }

    /**
     * Interne Funktion des SDK.
     * Schlägt beim Anlegen einen UDP Socket für Syslog vor (ab Symcon 8.2 ausgewertet).
     */
    public function GetCompatibleParents(): string
    {
        return json_encode([
            'type'    => 'require',
            'modules' => [[
                'moduleID' => \Omada\GUID::UdpSocket,
                'initial'  => ['Open' => true, 'BindPort' => Syslog::DefaultPort]
            ]]
        ]);
    }

    /**
     * Richtet das Remote-Logging (Syslog) aller Sites auf den UDP Socket dieser Instanz ein.
     * Geräte senden keine eigenen Verbindungsprotokolle (moreClientLog = false).
     *
     * @return string|false Ergebnistext für das Formular, false bei Fehler
     */
    public function SetupSyslog(): string|false
    {
        $Port = $this->SyslogPort();
        if ($Port === 0) {
            echo $this->Translate('The UDP socket (parent) is missing, closed or has no port.') . PHP_EOL;
            return false;
        }
        try {
            $Sites = $this->RequestAllPages('sites');
            foreach ($Sites as $Site) {
                $this->Request(HTTP::PATCH, 'sites/' . $Site['siteId'] . '/remote-logging', ['remoteLog' => [
                    'enable'        => true,
                    'host'          => $this->LocalAddress(),
                    'port'          => $Port,
                    'moreClientLog' => false,
                    'resource'      => 0,
                    'protocol'      => 0
                ]]);
            }
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
        return sprintf($this->Translate('Syslog set up for %d site(s): %s port %d.'), count($Sites), $this->LocalAddress(), $Port);
    }

    /**
     * Schaltet das Remote-Logging aller Sites ab, die an diese Instanz senden.
     *
     * @return string|false Ergebnistext für das Formular, false bei Fehler
     */
    public function RemoveSyslog(): string|false
    {
        $Count = 0;
        try {
            foreach ($this->RequestAllPages('sites') as $Site) {
                $Path = 'sites/' . $Site['siteId'] . '/remote-logging';
                $Current = $this->Request(HTTP::GET, $Path)['remoteLog'] ?? [];
                // Nur abschalten, wenn die Site an diese Instanz sendet.
                if (($Current['enable'] ?? false) && (($Current['host'] ?? '') === $this->LocalAddress())) {
                    $Current['enable'] = false;
                    $this->Request(HTTP::PATCH, $Path, ['remoteLog' => $Current]);
                    $Count++;
                }
            }
        } catch (\Exception $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
            return false;
        }
        return sprintf($this->Translate('Syslog disabled for %d site(s).'), $Count);
    }

    /**
     * Interne Funktion des SDK.
     * Nimmt die Webhook-Nachrichten des Controllers entgegen.
     */
    protected function ProcessHookData(): void
    {
        if (!$this->ReadPropertyBoolean(Property::Webhook) || ($this->Host === '')) {
            http_response_code(404);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return;
        }
        $Payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($Payload) || !hash_equals($this->WebhookSecret(), (string) ($Payload[Webhook::SecretField] ?? ''))) {
            $this->SendDebug('Webhook rejected', 'from ' . ($_SERVER['REMOTE_ADDR'] ?? '?'), 0);
            http_response_code(403);
            return;
        }
        http_response_code(200);
        unset($Payload[Webhook::SecretField]);
        $this->SendDebug('Webhook', json_encode($Payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0);
        foreach ((array) ($Payload['text'] ?? []) as $Text) {
            $this->HandleEvent($this->SiteMap[$Payload['Site'] ?? ''] ?? '', 'Webhook', (string) $Text);
        }
    }

    /**
     * Verarbeitet ein Ereignis aus Webhook oder Syslog: an die Kinder senden und Abfragezyklus anstoßen.
     * Online-/Offline-Meldungen von Clients werden zusätzlich strukturiert mitgegeben.
     */
    private function HandleEvent(string $SiteId, string $Source, string $Text): void
    {
        $Event = ['Source' => $Source, 'Text' => $Text, 'Timestamp' => time()];
        $Client = Protocol::ParseClientEvent($Text);
        if (!is_null($Client)) {
            $Event = array_merge($Event, $Client);
        }
        $this->SendDebug('Event ' . $Source, ($SiteId !== '' ? $SiteId : '-') . ': ' . $Text, 0);
        $this->SendToChildren($SiteId, Flow::TypeEvent, $Event);
        // Abfragezyklus kurz verzögert starten; weitere Ereignisse in dieser Zeit lösen keinen zusätzlichen Zyklus aus.
        $this->SetTimerInterval(Timer::Poll, Webhook::PollDelay);
    }

    /**
     * Port des UDP Sockets (Parent), 0 wenn keiner verbunden oder geschlossen.
     */
    private function SyslogPort(): int
    {
        $ParentId = IPS_GetInstance($this->InstanceID)['ConnectionID'];
        if (($ParentId === 0) || !$this->HasActiveParent()) {
            return 0;
        }
        return (int) IPS_GetProperty($ParentId, 'BindPort');
    }

    /**
     * Secret des Webhooks: aus der Eigenschaft (im Controller angelegter Webhook), sonst das automatisch erzeugte.
     */
    private function WebhookSecret(): string
    {
        $Secret = $this->ReadPropertyString(Property::WebhookSecret);
        return $Secret !== '' ? $Secret : $this->ReadAttributeString(Attribute::WebhookSecret);
    }

    /**
     * Adresse, unter der der Controller den Hook dieser Instanz erreicht.
     * Ohne Eintrag: lokale IP auf dem Weg zum Controller und Standard-Port.
     */
    private function WebhookUrl(): string
    {
        $Base = rtrim(trim($this->ReadPropertyString(Property::WebhookHost)), '/');
        if ($Base === '') {
            $Base = 'http://' . $this->LocalAddress() . ':' . Webhook::DefaultPort;
        }
        return $Base . '/hook/' . Webhook::HookPrefix . $this->InstanceID;
    }

    /**
     * Ermittelt die eigene IP-Adresse, über die der Controller erreicht wird (UDP, es werden keine Daten gesendet).
     */
    private function LocalAddress(): string
    {
        $ControllerHost = (string) parse_url(Protocol::NormalizeHost($this->ReadPropertyString(Property::Host)), PHP_URL_HOST);
        $Address = '127.0.0.1';
        $Socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($Socket !== false) {
            if (($ControllerHost !== '') && @socket_connect($Socket, gethostbyname($ControllerHost), 9)) {
                @socket_getsockname($Socket, $Address);
            }
            socket_close($Socket);
        }
        return $Address;
    }

    /**
     * Sucht die ID eines am Controller eingerichteten Webhooks anhand der Adresse.
     *
     * @return string ID oder leer
     */
    private function FindWebhookId(string $Url): string
    {
        $List = $this->Request(HTTP::GET, 'webhook/settings');
        foreach (is_array($List) ? $List : [] as $Entry) {
            if (in_array($Url, $Entry['urlList'] ?? [], true)) {
                return (string) ($Entry['webhookId'] ?? $Entry['id'] ?? '');
            }
        }
        return '';
    }

    /**
     * Liefert den Namen eines Webhooks am Controller.
     */
    private function FindWebhookName(string $WebhookId): string
    {
        $List = $this->Request(HTTP::GET, 'webhook/settings');
        foreach (is_array($List) ? $List : [] as $Entry) {
            if (($Entry['webhookId'] ?? $Entry['id'] ?? '') === $WebhookId) {
                return (string) ($Entry['name'] ?? 'Symcon');
            }
        }
        return 'Symcon-' . $this->InstanceID;
    }

    /**
     * Blendet die Felder der nicht gewählten Anmeldeart aus.
     */
    private function SetFormVisibility(array &$Elements, bool $ApiKeyMode): void
    {
        foreach ($Elements as &$Element) {
            if (isset($Element['items'])) {
                $this->SetFormVisibility($Element['items'], $ApiKeyMode);
            }
            switch ($Element['name'] ?? '') {
                case Property::ClientId:
                case Property::ClientSecret:
                    $Element['visible'] = !$ApiKeyMode;
                    break;
                case Property::ApiKey:
                    $Element['visible'] = $ApiKeyMode;
                    break;
            }
        }
    }

    /**
     * Prüft, ob alle für die gewählte Anmeldeart nötigen Eigenschaften gefüllt sind.
     */
    private function IsConfigComplete(string $Host): bool
    {
        if (!preg_match('/^https?:\/\/.+/i', $Host)) {
            return false;
        }
        if ($this->ReadPropertyInteger(Property::AuthMode) === AuthMode::ApiKey) {
            return $this->ReadPropertyString(Property::ApiKey) !== '';
        }
        return ($this->ReadPropertyString(Property::ClientId) !== '') && ($this->ReadPropertyString(Property::ClientSecret) !== '');
    }

    /**
     * Ermittelt Omada-ID und Version, meldet sich an, setzt Status und Timer.
     *
     * @param bool $AlwaysReport Fehler immer ausgeben (ApplyChanges), sonst nur beim Wechsel des Status
     *
     * @return bool true wenn verbunden
     */
    private function Connect(bool $AlwaysReport = false): bool
    {
        $StatusBefore = $this->GetStatus();
        try {
            $this->ReadControllerInfo();
            if ($this->ReadPropertyInteger(Property::AuthMode) === AuthMode::ClientCredentials) {
                $this->Login();
            } else {
                // API Key: ein lesender Aufruf prüft den Schlüssel.
                $this->Request(HTTP::GET, 'sites?page=1&pageSize=1');
            }
        } catch (\Exception $e) {
            $this->SetErrorState($e);
            if ($AlwaysReport || ($this->GetStatus() !== $StatusBefore)) {
                echo $this->ErrorMessage($e) . PHP_EOL;
            }
            // Wiederverbinden übernimmt der Timer.
            $this->SetTimerInterval(Timer::Poll, max($this->ReadPropertyInteger(Property::Interval), self::ReconnectInterval) * 1000);
            return false;
        }
        $this->SetStatus(IS_ACTIVE);
        $this->SetTimerInterval(Timer::Poll, $this->ReadPropertyInteger(Property::Interval) * 1000);
        return true;
    }

    /**
     * Liest Omada-ID und Version des Controllers (ohne Anmeldung).
     * Ist die Eigenschaft Omada-ID gefüllt, hat sie Vorrang.
     *
     * @throws ConnectionException|ApiException
     */
    private function ReadControllerInfo(): void
    {
        $Info = Protocol::ParseResponse($this->Http(HTTP::GET, $this->Host . Protocol::InfoPath));
        $this->ControllerVersion = (string) ($Info['controllerVer'] ?? '');
        $OmadaId = $this->ReadPropertyString(Property::OmadaId);
        if ($OmadaId === '') {
            $OmadaId = (string) ($Info['omadacId'] ?? '');
        } elseif (($Info['omadacId'] ?? $OmadaId) !== $OmadaId) {
            $this->SendDebug('Warning', 'Omada ID differs from controller: ' . $Info['omadacId'], 0);
        }
        if ($OmadaId === '') {
            throw new ApiException('Omada ID could not be determined.');
        }
        $this->OmadaId = $OmadaId;
        $this->SendDebug('Controller', 'Version ' . $this->ControllerVersion . ', Omada ID ' . $OmadaId, 0);
    }

    /**
     * Holt ein neues Access Token (Client Credentials).
     *
     * @throws ConnectionException|ApiException
     */
    private function Login(): void
    {
        $Url = Protocol::BuildTokenUrl($this->Host, ['grant_type' => 'client_credentials']);
        $Result = Protocol::ParseResponse($this->Http(HTTP::POST, $Url, [
            'omadacId'      => $this->OmadaId,
            'client_id'     => $this->ReadPropertyString(Property::ClientId),
            'client_secret' => $this->ReadPropertyString(Property::ClientSecret)
        ]));
        $this->StoreToken($Result);
    }

    /**
     * Erneuert das Access Token per Refresh Token.
     *
     * @throws ConnectionException|ApiException
     */
    private function Refresh(): void
    {
        $Url = Protocol::BuildTokenUrl($this->Host, [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $this->ReadAttributeString(Attribute::RefreshToken),
            'client_id'     => $this->ReadPropertyString(Property::ClientId),
            'client_secret' => $this->ReadPropertyString(Property::ClientSecret)
        ]);
        $Result = Protocol::ParseResponse($this->Http(HTTP::POST, $Url));
        $this->StoreToken($Result);
    }

    /**
     * Speichert die Token-Daten einer Token-Antwort.
     *
     * @throws ApiException bei unvollständiger Antwort
     */
    private function StoreToken(mixed $Result): void
    {
        if (!is_array($Result) || !isset($Result['accessToken'], $Result['expiresIn'])) {
            throw new ApiException('Invalid answer from controller.');
        }
        $this->WriteAttributeString(Attribute::AccessToken, (string) $Result['accessToken']);
        if (isset($Result['refreshToken'])) {
            $this->WriteAttributeString(Attribute::RefreshToken, (string) $Result['refreshToken']);
        }
        $Expires = time() + (int) $Result['expiresIn'];
        $this->WriteAttributeInteger(Attribute::TokenExpires, $Expires);
        $this->SendDebug('Token', 'valid until ' . date('d.m.Y H:i:s', $Expires), 0);
    }

    /**
     * Verwirft gespeicherte Tokens (z.B. nach Änderung der Zugangsdaten).
     */
    private function ClearToken(): void
    {
        $this->WriteAttributeString(Attribute::AccessToken, '');
        $this->WriteAttributeString(Attribute::RefreshToken, '');
        $this->WriteAttributeInteger(Attribute::TokenExpires, 0);
    }

    /**
     * Stellt sicher, dass ein gültiges Access Token vorliegt (nur Client Credentials).
     * Erst per Refresh Token, bei Fehlschlag per neuer Anmeldung.
     *
     * @param bool $Force Token unabhängig vom Ablaufzeitpunkt erneuern
     *
     * @throws ConnectionException|ApiException
     */
    private function EnsureToken(bool $Force = false): void
    {
        if (!$Force && $this->IsTokenValid()) {
            return;
        }
        $Locked = $this->lock(Locks::Token);
        try {
            // Ein anderer Thread kann das Token inzwischen erneuert haben.
            if (!$Force && $this->IsTokenValid()) {
                return;
            }
            if ($this->ReadAttributeString(Attribute::RefreshToken) !== '') {
                try {
                    $this->Refresh();
                    return;
                } catch (ApiException $e) {
                    $this->SendDebug('Refresh failed', $e->getMessage(), 0);
                }
            }
            $this->Login();
        } finally {
            if ($Locked) {
                $this->unlock(Locks::Token);
            }
        }
    }

    /**
     * Prüft, ob das gespeicherte Access Token noch ausreichend lange gültig ist.
     */
    private function IsTokenValid(): bool
    {
        return ($this->ReadAttributeString(Attribute::AccessToken) !== '')
            && ($this->ReadAttributeInteger(Attribute::TokenExpires) - self::TokenRenewBefore > time());
    }

    /**
     * Führt eine Anfrage an die Open API aus (mit Anmeldung).
     * Setzt bei Verbindungs- und Anmeldefehlern den Status, gibt selbst aber nichts aus.
     *
     * @param string     $Path       Pfad relativ zu /openapi/v1/{omadacId}/ inkl. Query
     * @param array|null $Body       JSON-Body oder null
     * @param string     $ApiVersion Header api-version, leer = ohne
     *
     * @throws ConnectionException|ApiException
     *
     * @return mixed Feld 'result' der Antwort
     */
    private function Request(string $Method, string $Path, ?array $Body = null, string $ApiVersion = ''): mixed
    {
        if (($this->Host === '') || ($this->OmadaId === '')) {
            throw new ConnectionException('Instance is not connected.');
        }
        $ApiKeyMode = $this->ReadPropertyInteger(Property::AuthMode) === AuthMode::ApiKey;
        $Url = Protocol::BuildApiUrl($this->Host, $this->OmadaId, $Path);
        $Headers = $ApiVersion !== '' ? ['api-version: ' . $ApiVersion] : [];
        for ($Try = 0; ; $Try++) {
            try {
                if ($ApiKeyMode) {
                    $Auth = 'Authorization: Bearer ' . $this->ReadPropertyString(Property::ApiKey);
                } else {
                    $this->EnsureToken($Try > 0);
                    $Auth = 'Authorization: AccessToken=' . $this->ReadAttributeString(Attribute::AccessToken);
                }
                $Result = Protocol::ParseResponse($this->Http($Method, $Url, $Body, array_merge($Headers, [$Auth])));
            } catch (AuthException $e) {
                // Einmal mit neuem Token wiederholen.
                if (!$ApiKeyMode && ($Try === 0)) {
                    $this->SendDebug('Token rejected', $e->getMessage(), 0);
                    continue;
                }
                $this->SetErrorState($e);
                throw $e;
            } catch (ConnectionException $e) {
                $this->SetErrorState($e);
                throw $e;
            }
            if ($this->GetStatus() !== IS_ACTIVE) {
                $this->SetStatus(IS_ACTIVE);
            }
            return $Result;
        }
    }

    /**
     * Führt eine HTTP-Anfrage aus. Sensible Daten erscheinen nicht im Debug.
     *
     * @param string[] $Headers zusätzliche Header
     *
     * @throws ConnectionException bei Verbindungsfehlern und HTTP 5xx
     * @throws AuthException       bei HTTP 401/403
     * @throws ApiException        bei sonstigen HTTP-Fehlern
     *
     * @return string Body der Antwort
     */
    private function Http(string $Method, string $Url, ?array $Body = null, array $Headers = []): string
    {
        // Query enthält bei Token-Anfragen Secrets, daher nicht ausgeben.
        $this->SendDebug('Request', $Method . ' ' . (str_contains($Url, Protocol::TokenPath) ? preg_replace('/\?.*$/', '?***', $Url) : $Url), 0);
        $ch = curl_init($Url);
        $Headers = array_merge([
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent: Symcon Omada Library'
        ], $Headers);
        foreach ($Headers as $Header) {
            if (stripos($Header, 'api-version') === 0) {
                $this->SendDebug('Request Header', $Header, 0);
            }
        }
        if ($Method !== HTTP::GET) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, is_null($Body) ? '' : json_encode($Body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            if (!is_null($Body)) {
                $this->SendDebug('Request Body', json_encode(Protocol::MaskSensitive($Body)), 0);
            }
        }
        $ResponseHeaders = [];
        $VerifySSL = $this->ReadPropertyBoolean(Property::VerifySSL);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $Method,
            CURLOPT_HTTPHEADER     => $Headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => self::RequestTimeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => $VerifySSL,
            CURLOPT_SSL_VERIFYHOST => $VerifySSL ? 2 : 0,
            CURLOPT_HEADERFUNCTION => function ($ch, string $Line) use (&$ResponseHeaders): int
            {
                $Parts = explode(':', $Line, 2);
                if (count($Parts) === 2) {
                    $ResponseHeaders[strtolower(trim($Parts[0]))] = trim($Parts[1]);
                }
                return strlen($Line);
            }
        ]);
        $Response = curl_exec($ch);
        $HttpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $CurlError = curl_error($ch);
        if (isset($ResponseHeaders['deprecation'])) {
            $this->SendDebug('Deprecated', 'Sunset: ' . ($ResponseHeaders['sunset'] ?? '?'), 0);
        }
        if (($Response === false) || ($HttpCode === 0)) {
            $this->SendDebug('Connection error', $CurlError, 0);
            // Technisches Detail von curl als vorherige Ausnahme anhängen (nicht übersetzbar).
            throw new ConnectionException('Controller not reachable.', 0, $CurlError !== '' ? new \Exception($CurlError) : null);
        }
        $Debug = $this->MaskBody((string) $Response);
        if (strlen($Debug) > self::DebugResponseLength) {
            $Debug = mb_strcut($Debug, 0, self::DebugResponseLength) . ' … (' . strlen($Debug) . ' bytes)';
        }
        $this->SendDebug('Response ' . $HttpCode, $Debug, 0);
        if (($HttpCode === 401) || ($HttpCode === 403)) {
            throw new AuthException('Access denied by controller.', $HttpCode);
        }
        if ($HttpCode === 429) {
            throw new ApiException('API rate limit exceeded.', $HttpCode);
        }
        if ($HttpCode >= 500) {
            throw new ConnectionException('Controller reported a server error.', $HttpCode);
        }
        if ($HttpCode >= 400) {
            throw new ApiException('Request rejected by controller.', $HttpCode);
        }
        return (string) $Response;
    }

    /**
     * Maskiert sensible Werte einer JSON-Antwort für das Debug.
     */
    private function MaskBody(string $Body): string
    {
        $Data = json_decode($Body, true);
        if (!is_array($Data)) {
            return $Body;
        }
        return (string) json_encode(Protocol::MaskSensitive($Data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Setzt den Fehlerstatus passend zur Ausnahme.
     *
     * Ausgaben macht der Aufrufer (abhängig vom Statuswechsel).
     */
    private function SetErrorState(\Exception $e): void
    {
        $Current = $this->GetStatus();
        if ($e instanceof AuthException) {
            $Status = self::IS_Unauthorized;
        } elseif (($e instanceof ConnectionException) && ($Current === IS_ACTIVE)) {
            $Status = self::IS_ConnectionLost;
        } else {
            $Status = self::IS_NotReachable;
        }
        // Verbindungsverlust und Nichterreichbarkeit nicht abwechselnd melden.
        if (($Current === $Status) || (($Current === self::IS_ConnectionLost) && ($Status === self::IS_NotReachable))) {
            return;
        }
        $this->SetStatus($Status);
    }

    /**
     * Übersetzte Fehlermeldung einer Ausnahme, Fehlercode in Klammern.
     */
    private function ErrorMessage(\Exception $e): string
    {
        $Message = $this->Translate($e->getMessage());
        if (!is_null($e->getPrevious())) {
            $Message = rtrim($Message, '.') . ': ' . $e->getPrevious()->getMessage();
        }
        if ($e->getCode() !== 0) {
            $Message .= ' (' . $e->getCode() . ')';
        }
        return $Message;
    }

    /**
     * Zyklische Abfrage: Sites, Geräte und Clients je Site an die Kind-Instanzen senden.
     * Ist die Verbindung getrennt, wird zuerst neu verbunden.
     */
    private function Poll(): void
    {
        if ($this->Host === '') {
            return;
        }
        // Fehler zyklischer Abfragen immer melden (Log = Hinweis für den Nutzer, dass etwas defekt ist).
        if (($this->GetStatus() !== IS_ACTIVE) && !$this->Connect(true)) {
            return;
        }
        // Reguläres Intervall wiederherstellen (ein Webhook verkürzt es einmalig).
        $this->SetTimerInterval(Timer::Poll, $this->ReadPropertyInteger(Property::Interval) * 1000);
        try {
            $Sites = $this->RequestAllPages('sites');
            $this->SiteMap = array_column($Sites, 'siteId', 'name');
            $this->SendToChildren('', Flow::TypeSites, $Sites);
            foreach ($Sites as $Site) {
                $SiteId = (string) ($Site['siteId'] ?? '');
                if ($SiteId === '') {
                    continue;
                }
                $this->SendToChildren($SiteId, Flow::TypeDevices, $this->RequestAllPages('sites/' . $SiteId . '/devices'));
                $this->SendToChildren($SiteId, Flow::TypeClients, $this->RequestAllPages('sites/' . $SiteId . '/clients'));
            }
        } catch (ConnectionException|AuthException $e) {
            // Status hat Request() gesetzt; wiederverbinden im nächsten Zyklus.
            echo $this->ErrorMessage($e) . PHP_EOL;
            $this->SetTimerInterval(Timer::Poll, max($this->ReadPropertyInteger(Property::Interval), self::ReconnectInterval) * 1000);
        } catch (ApiException $e) {
            echo $this->ErrorMessage($e) . PHP_EOL;
        }
    }

    /**
     * Lädt alle Seiten einer Liste.
     *
     * @throws ConnectionException|ApiException
     *
     * @return array Einträge aus 'data' aller Seiten
     */
    private function RequestAllPages(string $Path): array
    {
        $Items = [];
        $Page = 1;
        do {
            $Result = $this->Request(HTTP::GET, $Path . '?page=' . $Page . '&pageSize=' . self::PageSize);
            $Data = $Result['data'] ?? [];
            $Items = array_merge($Items, $Data);
            $Total = (int) ($Result['totalRows'] ?? 0);
            $Page++;
        } while ((count($Data) > 0) && (count($Items) < $Total));
        return $Items;
    }

    /**
     * Verteilt Daten an die Kind-Instanzen.
     */
    private function SendToChildren(string $SiteId, string $Type, array $Data): void
    {
        $this->SendDebug('Send ' . $Type, ($SiteId !== '' ? $SiteId : '-') . ' (' . count($Data) . ')', 0);
        $this->SendDataToChildren(json_encode([
            Flow::DataID => \Omada\GUID::SendToChild,
            Flow::SiteId => $SiteId,
            Flow::Type   => $Type,
            Flow::Data   => $Data
        ]));
    }
}
