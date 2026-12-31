<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/autoload.php';
require_once __DIR__ . '/../libs/OmadaLib.php';

use Omada\Flow;
use Omada\HTTP;
use Omada\IO\Attribute;
use Omada\IO\Property;
use Omada\IO\Timer;
use PHPUnit\Framework\TestCase;

/**
 * Zustand der Replikation. Die Test-Stubs kennen diese Funktionen nicht.
 */
class ReplicationState
{
    public static bool $Active = false;
    public static int $Mode = 1;
    public static bool $Failover = false;
}

if (!function_exists('IPS_IsReplicationActive')) {
    function IPS_IsReplicationActive(): bool
    {
        return ReplicationState::$Active;
    }
    function IPS_GetReplicationMode(): int
    {
        return ReplicationState::$Mode;
    }
    function IPS_IsReplicationFailoverActive(): bool
    {
        return ReplicationState::$Failover;
    }
}

/**
 * Verhalten der IO auf dem Slave einer Replikation: StandBy, Befördern zum Master und Zurückstufen.
 */
class ReplicationTest extends TestCase
{
    private const Standby = 106;
    private const StandbyMessage = 'The instance is in standby of a replication.';

    /** @var resource|null Server, der Verbindungsversuche annimmt, aber nie antwortet */
    private $Server = null;
    private int $Port = 0;
    private int $IO = 0;

    public function setUp(): void
    {
        $this->setState(false);
        IPS\Kernel::reset();
        IPS\ModuleLoader::loadLibrary(__DIR__ . '/../library.json');
        $this->openServer();
        $this->IO = IPS_CreateInstance(\Omada\GUID::IO);
        IPS_SetConfiguration($this->IO, json_encode([
            Property::Open         => true,
            Property::Host         => 'http://127.0.0.1:' . $this->Port,
            Property::OmadaId      => 'abc',
            Property::ClientId     => 'id',
            Property::ClientSecret => 'secret'
        ]));
        parent::setUp();
    }

    public function tearDown(): void
    {
        $this->setState(false);
        $this->closeServer();
        parent::tearDown();
    }

    public function testStandbySendsNothing(): void
    {
        $this->setState(true);
        $this->writeToken('master');
        $this->assertSame('', $this->apply());
        $this->assertSame(self::Standby, $this->ioStatus());
        $this->assertSame(self::StandbyMessage, $this->request());
        $this->assertSame('', $this->poll());
        $this->assertFalse($this->isContacted());
        // Attribute kommen vom Master und bleiben unverändert.
        $this->assertSame('master', $this->readToken());

        // Bewusst geschlossen bleibt geschlossen.
        IPS_SetProperty($this->IO, Property::Open, false);
        $this->apply();
        $this->assertSame(IS_INACTIVE, $this->ioStatus());
    }

    public function testPromoteAndDemote(): void
    {
        // Niemand antwortet: Ein Verbindungsversuch endet sofort mit Status 201.
        $this->closeServer();
        $this->setState(true);
        $this->writeToken('master');
        $this->apply();
        $this->setState(true, true);
        $this->assertNotSame('', $this->apply());
        $this->assertSame(IS_EBASE + 1, $this->ioStatus());
        $this->assertSame('', $this->readToken());
        // Symcon verbindet im Fehlerstatus per ApplyChanges neu, das Umstellen des Syslog-Ziels bleibt vorgemerkt.
        $this->apply();
        $this->assertTrue(IPS\InstanceManager::getInstanceInterface($this->IO)->SyslogRetarget);

        // Zurückgestuft im Fehlerstatus, also ohne ApplyChanges: Es wird trotzdem nichts gesendet.
        $this->openServer();
        $this->setState(true);
        $this->assertSame(self::StandbyMessage, $this->request());
        $this->assertSame('', $this->poll());
        $this->assertSame(IS_EBASE + 1, $this->ioStatus());
        $this->apply();
        $this->assertSame(self::Standby, $this->ioStatus());
        $this->assertFalse($this->isContacted());
    }

    public function testOtherModeConnects(): void
    {
        $this->closeServer();
        $this->setState(true);
        ReplicationState::$Mode = 0;
        $this->assertNotSame('', $this->apply());
        $this->assertSame(IS_EBASE + 1, $this->ioStatus());
    }

    private function setState(bool $Active, bool $Failover = false): void
    {
        ReplicationState::$Active = $Active;
        ReplicationState::$Mode = 1;
        ReplicationState::$Failover = $Failover;
    }

    private function openServer(): void
    {
        $this->Server = stream_socket_server('tcp://127.0.0.1:' . $this->Port);
        $this->Port = (int) substr(strrchr(stream_socket_get_name($this->Server, false), ':'), 1);
    }

    private function closeServer(): void
    {
        if (is_resource($this->Server)) {
            fclose($this->Server);
        }
        $this->Server = null;
    }

    private function isContacted(): bool
    {
        $Read = [$this->Server];
        $Write = $Except = null;
        return stream_select($Read, $Write, $Except, 0, 100000) > 0;
    }

    private function ioStatus(): int
    {
        return IPS_GetInstance($this->IO)['InstanceStatus'];
    }

    private function writeToken(string $Token): void
    {
        $Instance = IPS\InstanceManager::getInstanceInterface($this->IO);
        (new ReflectionMethod($Instance, 'WriteAttributeString'))->invoke($Instance, Attribute::AccessToken, $Token);
    }

    private function readToken(): string
    {
        $Instance = IPS\InstanceManager::getInstanceInterface($this->IO);
        return (new ReflectionMethod($Instance, 'ReadAttributeString'))->invoke($Instance, Attribute::AccessToken);
    }

    /** Übernimmt die Einstellungen und liefert die Meldung. */
    private function apply(): string
    {
        return $this->capture(fn () => IPS_ApplyChanges($this->IO));
    }

    /** Zyklische Abfrage, liefert die Meldung. */
    private function poll(): string
    {
        return $this->capture(fn () => IPS\InstanceManager::getInstanceInterface($this->IO)->RequestAction(Timer::Poll, true));
    }

    private function capture(callable $Call): string
    {
        ob_start();
        try {
            $Call();
        } finally {
            $Text = ob_get_clean();
        }
        return $Text;
    }

    /** Anfrage eines Kindes, liefert die Fehlermeldung. */
    private function request(): string
    {
        $Instance = IPS\InstanceManager::getInstanceInterface($this->IO);
        return json_decode($Instance->ForwardData(json_encode([Flow::Method => HTTP::GET, Flow::Path => 'sites'])), true)[Flow::Error] ?? '';
    }
}
