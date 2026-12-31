<?php

declare(strict_types=1);

/**
 * Gemeinsames Anlegen und Beschreiben von Statusvariablen nach Definitionstabellen.
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2024-2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */

namespace Omada
{
    use Omada\Device\Definition;
    use Omada\Device\Property;
    use Omada\Device\Variables;

    /**
     * Legt Variablen nach einer Definitionstabelle an und schreibt Werte.
     *
     * Werte haben die Form [konkreter Ident => [Vorlage, Argument, Wert, Namensargument?, Position?]].
     * Vorlage = Schlüssel der Definitionstabelle; Namensargument ersetzt %s/%d im übersetzten Namen
     * (Standard: Argument); Position überschreibt die Position der Definition.
     */
    trait VariableWriter
    {
        /**
         * Definitionstabelle des Moduls (Vorlage => Definition).
         */
        abstract protected function VariableDefinitions(): array;

        /**
         * Wert nicht schreiben (z.B. kleine Sprünge eines berechneten Werts).
         */
        protected function SkipValue(string $Ident, mixed $Value): bool
        {
            return false;
        }

        /**
         * Registriert die Variablen (legt fehlende an, aktualisiert die Darstellung vorhandener) und schreibt die Werte.
         */
        protected function WriteValues(array $Values): void
        {
            foreach ($Values as $Ident => $Entry) {
                [$Template, $Argument, $Value] = $Entry;
                $Exists = $this->FindIDForIdent($Ident) > 0;
                $NameArgument = $Entry[3] ?? null;
                $Rename = false;
                if (self::IsPortTemplate($Template)) {
                    // Port-Variablen heißen nach dem Portnamen und den Einstellungen im Formular (PortName).
                    $NameArgument = $this->PortName((int) $Argument);
                    if ($NameArgument === null) {
                        // Portname noch unbekannt: neue Variable erst mit Namen anlegen, vorhandene weiter beschreiben.
                        if ($Exists && !$this->SkipValue($Ident, $Value)) {
                            $this->SetValue($Ident, $Value);
                        }
                        continue;
                    }
                    $Rename = $Exists && $this->RenameVariables();
                }
                // Immer registrieren: Bei vorhandenen Variablen übernimmt Symcon nur die Standard-Darstellung
                // (Name, Position und eigene Darstellung des Nutzers bleiben), so kommen korrigierte Darstellungen an.
                $this->RegisterDefinedVariable($Template, $Argument, $NameArgument, $Entry[4] ?? null);
                if ($Rename) {
                    $this->UpdateVariableName($Ident, $this->DefinedVariableName($Template, $Argument, $NameArgument));
                }
                if ($Exists && $this->SkipValue($Ident, $Value)) {
                    continue;
                }
                $this->SetValue($Ident, $Value);
            }
        }

        /**
         * Portname laut Controller für die Namen seiner Variablen.
         *
         * @return string|null leer = Port ohne Namen, null = Portname noch nicht bekannt
         */
        protected function PortName(int $Port): ?string
        {
            return '';
        }

        /**
         * Aufbau der Namen der Port-Variablen: Eigenschaft => Wert.
         */
        protected function NameOptions(): array
        {
            return Property::NameOptions;
        }

        /**
         * Name einer Port-Variable nach Portname und Einstellungen.
         */
        protected function PortVariableName(string $Template, int $Number, string $PortName, array $Options): string
        {
            return PortName::Build($this->Translate($this->VariableDefinitions()[$Template][Definition::Name]), $Template === Variables::PortEnable, $Number, $PortName, $Options);
        }

        /**
         * Port-Variablen automatisch umbenennen (Option des Nutzers, Standard aus).
         */
        protected function RenameVariables(): bool
        {
            return false;
        }

        /**
         * Legt eine Variable nach ihrer Definition an (Name und Beschriftungen übersetzt).
         */
        protected function RegisterDefinedVariable(string $Template, string|int|null $Argument, string|int|null $NameArgument = null, ?int $Position = null): string
        {
            $Definition = $this->VariableDefinitions()[$Template];
            $Name = $this->DefinedVariableName($Template, $Argument, $NameArgument);
            $Ident = ($Argument === null) ? $Template : sprintf($Template, $Argument);
            $Position ??= $Definition[Definition::Position];
            $Presentation = $this->TranslatePresentation($Definition[Definition::Presentation]);
            switch ($Definition[Definition::Type]) {
                case VARIABLETYPE_BOOLEAN:
                    $this->RegisterVariableBoolean($Ident, $Name, $Presentation, $Position);
                    break;
                case VARIABLETYPE_INTEGER:
                    $this->RegisterVariableInteger($Ident, $Name, $Presentation, $Position);
                    break;
                case VARIABLETYPE_FLOAT:
                    $this->RegisterVariableFloat($Ident, $Name, $Presentation, $Position);
                    break;
                default:
                    $this->RegisterVariableString($Ident, $Name, $Presentation, $Position);
            }
            if ($Definition[Definition::Action] ?? false) {
                $this->EnableAction($Ident);
            }
            return $Ident;
        }

        /**
         * Vorlage einer Port-Variable (Ident Port%d…).
         */
        private static function IsPortTemplate(string $Template): bool
        {
            return str_starts_with($Template, 'Port%d');
        }

        /**
         * Übersetzter Name einer Variable nach ihrer Definition.
         */
        private function DefinedVariableName(string $Template, string|int|null $Argument, string|int|null $NameArgument): string
        {
            if (self::IsPortTemplate($Template)) {
                return $this->PortVariableName($Template, (int) $Argument, (string) $NameArgument, $this->NameOptions());
            }
            $Name = $this->Translate($this->VariableDefinitions()[$Template][Definition::Name]);
            $NameArgument ??= $Argument;
            return ($NameArgument === null) ? $Name : sprintf($Name, $NameArgument);
        }

        /**
         * Passt den Namen einer vorhandenen Port-Variable an den Portnamen im Controller an.
         *
         * @symcon Umbenannt werden nur eigene Variablen und nur, wenn der Nutzer die Option „Variablen automatisch umbenennen“
         *         eingeschaltet hat (Standard aus). Formular und README weisen darauf hin, dass dabei auch eigene Namen überschrieben werden.
         */
        private function UpdateVariableName(string $Ident, string $Name): void
        {
            $VariableID = $this->FindIDForIdent($Ident);
            $Current = IPS_GetName($VariableID);
            if ($Current !== $Name) {
                $this->SendDebug('Rename', $Current . ' => ' . $Name, 0);
                IPS_SetName($VariableID, $Name);
            }
        }

        /**
         * Übersetzt alle angezeigten Texte (Präfix, Suffix, Beschriftungen in OPTIONS und INTERVALS)
         * und kodiert die Listen als JSON. Einheiten ohne Eintrag in der locale.json bleiben unverändert.
         */
        private function TranslatePresentation(array $Presentation): array
        {
            foreach (PresentationTexts::Parameters as $Parameter) {
                if (is_string($Presentation[$Parameter] ?? null) && ($Presentation[$Parameter] !== '')) {
                    $Presentation[$Parameter] = $this->Translate($Presentation[$Parameter]);
                }
            }
            foreach (PresentationTexts::ListFields as $List => $Fields) {
                if (!isset($Presentation[$List])) {
                    continue;
                }
                // Lokale Kopie: Ein foreach mit Referenz direkt auf $Presentation[$List] macht den Eintrag
                // selbst zur PHP-Referenz (bleibt auch nach unset und Zuweisung). Die C++-Edition (9.1) löst
                // Referenzen im Darstellungs-Array nicht auf: "Cannot auto-convert value for parameter
                // PresentationOptional (Type is not supported)" (paresy, Forum 145293).
                $Entries = $Presentation[$List];
                foreach ($Entries as &$Entry) {
                    foreach ($Fields as $Field) {
                        if (is_string($Entry[$Field] ?? null) && ($Entry[$Field] !== '')) {
                            $Entry[$Field] = $this->Translate($Entry[$Field]);
                        }
                    }
                }
                unset($Entry);
                $Presentation[$List] = json_encode($Entries);
            }
            return $Presentation;
        }
    }

    /**
     * Angezeigte Texte einer Darstellung, die übersetzt werden.
     */
    class PresentationTexts
    {
        /**
         * Parameter der Darstellung mit Text.
         */
        public const Parameters = ['PREFIX', 'SUFFIX'];

        /**
         * Felder mit Text je Liste (OPTIONS, INTERVALS).
         */
        public const ListFields = [
            'OPTIONS'   => ['Caption'],
            'INTERVALS' => ['ConstantValue', 'PrefixValue', 'SuffixValue']
        ];
    }
}
