<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoPlatforms;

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
     * @return array<int, array{message: string, action: callable}>
     */
    public function steps(string $templateSuffix, callable $run): array
    {
        $template = self::TEMPLATE . $templateSuffix;

        return [
            [
                'message' => 'Creating ' . self::MODULE . ' module from ' . $template,
                'action' => fn () => $run('module:generate', ['module' => self::MODULE, '--yes' => true, '--template' => $template]),
            ],
            [
                'message' => 'Generating OpenAPI docs for ' . self::MODULE,
                'action' => fn () => $run('install:openapi', ['module' => self::MODULE]),
            ],
        ];
    }
}
