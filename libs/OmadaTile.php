<?php

declare(strict_types=1);

/**
 * Instanz-Kacheln für die Kachel-Visualisierung (HTML-SDK).
 * Grundlage aus der FritzBox-Library desselben Autors (libs/FritzBoxTile.php).
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */

namespace Omada\Tile
{
    /**
     * Aktionen, die jede Kachel kennt.
     */
    class Action
    {
        /** Kachel fordert beim Start ihre Daten an. */
        public const Reload = 'TileReload';

        /** Gerät neu starten (Schaltfläche mit Sicherheitsabfrage in der Kachel). */
        public const Reboot = 'TileReboot';

        /** Firmware-Update starten (Schaltfläche mit Sicherheitsabfrage). */
        public const FirmwareUpdate = 'TileFirmwareUpdate';

        /** PoE eines Ports neu starten (Wert = Port). */
        public const PoeRecovery = 'TilePoeRecovery';

        /**
         * Statusvariable schalten (Wert = JSON {ident, value}): führt die wirksame Aktion der Variable aus
         * (eigene Aktion des Nutzers oder Standardaktion des Moduls), nie die Funktion des Moduls direkt.
         */
        public const Variable = 'TileVariable';
    }

    /**
     * Werte der Kernel-Konstanten (als eigene Konstanten, siehe Regel „Kernel-Konstanten und Mindestversion“).
     */
    class Kernel
    {
        public const VisualizationTypeHtml = 1;
        public const VisualizationTypeHtmlFullscreen = 2;
        public const VariableActionDisabled = 1;
    }
}

namespace Omada
{
    use Omada\Tile\Action;
    use Omada\Tile\Kernel;

    /**
     * Instanz-Kachel: Gerüst `libs/tile/tile.html`, gemeinsame Bausteine `tile.css`/`tile.js`
     * und das Skript des Moduls (`tile.js` im Modulordner bzw. `GetTileScriptFile()`).
     * Daten liefert das Modul über `GetTileData()`; die Kachel erhält sie beim Aufbau eingebettet
     * und danach per `UpdateVisualizationValue` (`PushTile()`).
     */
    trait Tile
    {
        /**
         * Flags für JSON, das in eine Script-Umgebung der Kachel eingebettet wird.
         */
        private static int $TileJsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        /**
         * Texte der gemeinsamen Bausteine (tile.js).
         *
         * @var string[]
         */
        private static array $TileCoreTexts = ['Cancel', 'OK', 'Close'];

        /**
         * Interne Funktion des SDK.
         * Liefert die Kachel mit den aktuellen Daten.
         */
        public function GetVisualizationTile(): string
        {
            $Config = [
                'instance' => $this->InstanceID,
                'texts'    => $this->GetTileTexts(),
                'data'     => $this->GetTileData()
            ];
            $Dir = __DIR__ . '/tile/';
            return strtr((string) file_get_contents($Dir . 'tile.html'), [
                '/*CONFIG*/null' => json_encode($Config, self::$TileJsonFlags),
                '/*STYLE*/'      => (string) file_get_contents($Dir . 'tile.css'),
                '/*CORE*/'       => (string) file_get_contents($Dir . 'tile.js'),
                '/*MODULE*/'     => $this->GetTileSharedScript() . file_get_contents($this->GetTileScriptFile())
            ]);
        }

        /**
         * Daten des Moduls für die Kachel.
         */
        abstract protected function GetTileData(): array;

        /**
         * Englische Texte des Modulskripts (Schlüssel für translate() der Kachel, Rückfall ohne Visu).
         *
         * @return string[]
         */
        abstract protected function GetTileTextKeys(): array;

        /**
         * Pfad zum Skript des Moduls.
         */
        abstract protected function GetTileScriptFile(): string;

        /**
         * Weitere gemeinsame Bausteine vor dem Skript des Moduls (z. B. `ports.js` für Switch und Gateway).
         */
        protected function GetTileSharedScript(): string
        {
            return '';
        }

        /**
         * Meldet die Instanz als Kachel an; ab 9.1 auch maximiert (HTML im Vollbild).
         */
        protected function RegisterTile(): void
        {
            $this->SetVisualizationType(defined('INSTANCE_VISUALIZATION_TYPE_HTML_FULLSCREEN') ? Kernel::VisualizationTypeHtmlFullscreen : Kernel::VisualizationTypeHtml);
        }

        /**
         * Sendet die aktuellen Daten an die Kachel.
         */
        protected function PushTile(): void
        {
            $this->UpdateVisualizationValue(json_encode(['type' => 'state', 'data' => $this->GetTileData()], self::$TileJsonFlags));
        }

        /**
         * Bedienaktionen, die alle Kacheln kennen.
         *
         * @return bool true, wenn die Aktion zur Kachel gehörte
         */
        protected function ProcessTileAction(string $Ident, mixed $Value): bool
        {
            if ($Ident === Action::Reload) {
                $this->PushTile();
                return true;
            }
            if ($Ident === Action::Variable) {
                $this->RunTileVariableAction((string) $Value);
                return true;
            }
            return false;
        }

        /**
         * Beschreibung einer eigenen Statusvariable für die Kachel: Wert, formatierter Wert, bedienbar, Farbe/Symbol.
         *
         * @return array|null null, wenn die Variable nicht existiert
         */
        protected function TileVariable(string $Ident): ?array
        {
            $VariableId = $this->FindIDForIdent($Ident);
            if (!$VariableId) {
                return null;
            }
            $Variable = IPS_GetVariable($VariableId);
            $Value = $this->GetValue($Ident);
            $Result = [
                'ident'  => $Ident,
                'name'   => IPS_GetName($VariableId),
                'value'  => $Value,
                'text'   => GetValueFormatted($VariableId),
                'action' => HasAction($VariableId) && ($Variable['VariableCustomAction'] !== Kernel::VariableActionDisabled),
                'color'  => -1,
                'icon'   => ''
            ];
            $Presentation = $this->TilePresentation($Variable);
            if (isset($Presentation['INTERVALS']) && ($Presentation['INTERVALS_ACTIVE'] ?? false)) {
                // Wertanzeige mit Intervallen: Farbe des passenden Intervalls
                $Intervals = is_string($Presentation['INTERVALS']) ? json_decode($Presentation['INTERVALS'], true) : $Presentation['INTERVALS'];
                foreach (is_array($Intervals) ? $Intervals : [] as $Interval) {
                    if (($Value >= ($Interval['IntervalMinValue'] ?? 0)) && ($Value <= ($Interval['IntervalMaxValue'] ?? 0)) && !empty($Interval['ColorActive'])) {
                        $Result['color'] = (int) ($Interval['ColorValue'] ?? -1);
                        break;
                    }
                }
            } elseif (isset($Presentation['OPTIONS'])) {
                $Options = is_string($Presentation['OPTIONS']) ? json_decode($Presentation['OPTIONS'], true) : $Presentation['OPTIONS'];
                foreach (is_array($Options) ? $Options : [] as $Option) {
                    if (isset($Option['Value']) && ($Option['Value'] == $Value) && !empty($Option['ColorActive'])) {
                        $Result['color'] = (int) ($Option['ColorValue'] ?? -1);
                        break;
                    }
                }
            }
            $Result['icon'] = (string) ($Presentation['ICON'] ?? ($Presentation['ICON_TRUE'] ?? ''));
            return $Result;
        }

        /**
         * Schalter der Kachel: Aktion der Statusvariable ausführen (RequestAction auf die Variable).
         * Ohne Variable oder mit abgeschalteter Aktion wird nichts geschaltet. Die Standardaktion landet
         * wieder in RequestAction des Moduls (mit dem Ident der Variable, nicht mit Action::Variable).
         *
         * @param string $Json {"ident": Ident der Variable, "value": neuer Wert}
         */
        private function RunTileVariableAction(string $Json): void
        {
            $Data = json_decode($Json, true);
            $Ident = is_array($Data) ? (string) ($Data['ident'] ?? '') : '';
            $Variable = ($Ident !== '') ? $this->TileVariable($Ident) : null;
            if (($Variable === null) || !$Variable['action'] || !array_key_exists('value', $Data)) {
                echo $this->Translate('This value cannot be switched.') . PHP_EOL;
                return;
            }
            \RequestAction($this->GetIDForIdent($Ident), $Data['value']);
        }

        /**
         * Darstellung, die gerade wirkt: eigene Darstellung des Nutzers, sonst die der Library.
         */
        private function TilePresentation(array $Variable): array
        {
            $Custom = $Variable['VariableCustomPresentation'] ?? [];
            if (is_array($Custom) && (count($Custom) > 0)) {
                return $Custom;
            }
            $Standard = $Variable['VariablePresentation'] ?? [];
            return is_array($Standard) ? $Standard : [];
        }

        /**
         * Übersetzte Texte der Kachel (Rückfall, wenn translate() der Visu fehlt).
         *
         * @return string[] Englischer Text => übersetzter Text
         */
        private function GetTileTexts(): array
        {
            $Texts = [];
            foreach (array_merge(self::$TileCoreTexts, $this->GetTileTextKeys()) as $Text) {
                $Texts[$Text] = $this->Translate($Text);
            }
            return $Texts;
        }
    }
}
