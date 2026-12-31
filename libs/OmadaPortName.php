<?php

declare(strict_types=1);

/**
 * Namen der Port-Variablen nach den Einstellungen im Formular (gleiche Regeln wie im Modul Network Switch).
 *
 * @author        Michael Tröger <nall4chan@gmail.com>
 * @copyright     2026 Michael Tröger
 * @license       Custom Non-Commercial Share-Alike License (see LICENSE)
 *
 * @version       0.1
 */

namespace Omada
{
    use Omada\Device\Property;
    use Omada\Device\Variables;

    /**
     * Setzt den Namen einer Port-Variable zusammen: Präfix, Nummer, Portname, Typ, Suffix.
     * Mit den Standardwerten entstehen „Kamera“ (Schalter „Port aktiv“), „Kamera PoE“ und „Kamera Verbindung“,
     * bei einem Port ohne Namen „Port 7“, „Port 7 PoE“ und „Port 7 Verbindung“.
     */
    class PortName
    {
        /**
         * @param string $Label    Übersetzte Beschriftung der Variable mit Platzhalter, z. B. „%s PoE“
         * @param bool   $IsActive Variable ist der Schalter „Port aktiv“
         * @param string $Name     Portname im Controller, leer = ohne Namen („Port5“ ist ein Portname)
         * @param array  $Options  Eigenschaft => Wert (Property::NameOptions)
         */
        public static function Build(string $Label, bool $IsActive, int $Number, string $Name, array $Options): string
        {
            $Prefix = (string) $Options[Property::NamePrefix];
            $Name = trim($Name);
            if ($Name === '') {
                // Endet das Präfix schon auf „Port“, genügt die Nummer. Der Typ bleibt hier immer stehen.
                $Parts = [(preg_match('/\bPort\s*$/ui', $Prefix) ? '' : 'Port ') . $Number];
                $WithType = true;
            } else {
                $Parts = $Options[Property::NameNumber] ? [(string) $Number, $Name] : [$Name];
                $WithType = (bool) $Options[Property::NameType];
            }
            if ($WithType && !($IsActive && $Options[Property::NameOmitActive])) {
                $Parts[] = trim(str_replace('%s', '', $Label));
            }
            return trim($Prefix . implode(' ', $Parts) . $Options[Property::NameSuffix]);
        }
    }

    /**
     * Einstellungen „Namen der Port-Variablen“ für Module mit VariableWriter (Switches und Gateway).
     */
    trait PortNaming
    {
        /**
         * Registriert die Eigenschaften des Panels (in Create aufrufen).
         */
        protected function RegisterNameOptions(): void
        {
            $this->RegisterPropertyBoolean(Property::RenameVariables, false);
            foreach (Property::NameOptions as $Option => $Default) {
                if (is_bool($Default)) {
                    $this->RegisterPropertyBoolean($Option, $Default);
                } else {
                    $this->RegisterPropertyString($Option, $Default);
                }
            }
        }

        /**
         * Option „Variablen automatisch umbenennen“.
         */
        protected function RenameVariables(): bool
        {
            return $this->ReadPropertyBoolean(Property::RenameVariables);
        }

        /**
         * Übernommene Einstellungen der Namen: Eigenschaft => Wert.
         */
        protected function NameOptions(): array
        {
            $Options = [];
            foreach (Property::NameOptions as $Option => $Default) {
                $Options[$Option] = is_bool($Default) ? $this->ReadPropertyBoolean($Option) : $this->ReadPropertyString($Option);
            }
            return $Options;
        }

        /**
         * Formular mit dem Beispiel zu den übernommenen Einstellungen.
         *
         * @param string $File form.json des Moduls
         */
        protected function FormWithNamePreview(string $File): string
        {
            $Form = json_decode(file_get_contents($File), true);
            foreach ($Form['elements'] as &$Element) {
                if (($Element['name'] ?? '') !== Property::NamePanel) {
                    continue;
                }
                foreach ($Element['items'] as &$Item) {
                    if (($Item['name'] ?? '') === Property::NamePreview) {
                        $Item['caption'] = $this->NamePreview($this->NameOptions());
                    }
                }
                unset($Item);
            }
            unset($Element);
            return (string) json_encode($Form);
        }

        /**
         * Aktualisiert das Beispiel im Formular mit den noch nicht übernommenen Einstellungen.
         *
         * @return bool true, wenn der Ident verarbeitet wurde
         */
        protected function ProcessNamePreview(string $Ident, mixed $Value): bool
        {
            if ($Ident !== Property::NamePreview) {
                return false;
            }
            $this->UpdateFormField(Property::NamePreview, 'caption', $this->NamePreview((array) json_decode((string) $Value, true) + Property::NameOptions));
            return true;
        }

        /**
         * Beispiel im Formular: Namen der Variablen „aktiv“, „PoE“ und „Verbindung“, mit und ohne Portname, je Zeile ein Name.
         */
        private function NamePreview(array $Options): string
        {
            $Names = fn (int $Number, string $PortName): string => implode("\n", array_map(
                fn (string $Template): string => '„' . $this->PortVariableName($Template, $Number, $PortName, $Options) . '“',
                [Variables::PortEnable, Variables::PortPoeEnable, Variables::PortLink]
            ));
            return $this->Translate('Example: port 7 with the name "Camera" becomes:') . "\n" . $Names(7, $this->Translate('Camera')) . "\n\n"
                . $this->Translate('Port 8 without a name becomes:') . "\n" . $Names(8, '');
        }
    }
}
