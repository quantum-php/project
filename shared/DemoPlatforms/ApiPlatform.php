<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoPlatforms;

use Shared\DemoSteps\DemoStep;

/**
 * Class ApiPlatform
 * @package Shared\DemoPlatforms
 */
class ApiPlatform extends DemoPlatform
{
    private const MODULE = 'Api';

    private const TEMPLATE = 'DemoApi';

    /**
     * The module, then its OpenAPI docs
     * @param callable(string, array<string, mixed>): void $run
     * @return array<int, DemoStep>
     */
    public function steps(string $templateSuffix, callable $run): array
    {
        $template = self::TEMPLATE . $templateSuffix;

        return [
            new DemoStep(
                'Creating ' . self::MODULE . ' module from ' . $template,
                fn () => $run('module:generate', ['module' => self::MODULE, '--yes' => true, '--template' => $template])
            ),
            new DemoStep(
                'Generating OpenAPI docs for ' . self::MODULE,
                fn () => $run('install:openapi', ['module' => self::MODULE])
            ),
        ];
    }
}
