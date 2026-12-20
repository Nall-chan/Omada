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
         * Schreibt Werte und legt fehlende Variablen an.
         */
        protected function WriteValues(array $Values): void
        {
            foreach ($Values as $Ident => $Entry) {
                [$Template, $Argument, $Value] = $Entry;
                if (!$this->FindIDForIdent($Ident)) {
                    $this->RegisterDefinedVariable($Template, $Argument, $Entry[3] ?? null, $Entry[4] ?? null);
                } elseif ($this->SkipValue($Ident, $Value)) {
                    continue;
                }
                $this->SetValue($Ident, $Value);
            }
        }

        /**
         * Legt eine Variable nach ihrer Definition an (Name und Beschriftungen übersetzt).
         */
        protected function RegisterDefinedVariable(string $Template, string|int|null $Argument, string|int|null $NameArgument = null, ?int $Position = null): string
        {
            $Definition = $this->VariableDefinitions()[$Template];
            $Name = $this->Translate($Definition[Definition::Name]);
            $NameArgument ??= $Argument;
            if ($NameArgument !== null) {
                $Name = sprintf($Name, $NameArgument);
            }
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
                foreach ($Presentation[$List] as &$Entry) {
                    foreach ($Fields as $Field) {
                        if (is_string($Entry[$Field] ?? null) && ($Entry[$Field] !== '')) {
                            $Entry[$Field] = $this->Translate($Entry[$Field]);
                        }
                    }
                }
                unset($Entry);
                $Presentation[$List] = json_encode($Presentation[$List]);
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
