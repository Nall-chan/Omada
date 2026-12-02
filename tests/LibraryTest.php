<?php

declare(strict_types=1);

include_once __DIR__ . '/stubs/Validator.php';

/**
 * Prüft library.json sowie module.json, form.json und locale.json aller Module.
 */
class LibraryTest extends TestCaseSymconValidation
{
    public function testValidateLibrary(): void
    {
        $this->validateLibrary(__DIR__ . '/..');
    }

    public function testValidateIO(): void
    {
        $this->validateModule(__DIR__ . '/../Omada IO');
    }

    public function testValidateConfigurator(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Configurator');
    }

    public function testValidateDiscovery(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Discovery');
    }

    public function testValidateSite(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Site');
    }

    public function testValidateAP(): void
    {
        $this->validateModule(__DIR__ . '/../Omada AP');
    }

    public function testValidateSwitch(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Switch');
    }

    public function testValidateSwitchES(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Switch ES');
    }

    public function testValidateGateway(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Gateway');
    }

    public function testValidateClients(): void
    {
        $this->validateModule(__DIR__ . '/../Omada Clients');
    }
}
