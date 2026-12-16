<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Shared\DemoPlatforms;

/**
 * Class WebPlatform
 * @package Shared\DemoPlatforms
 */
class WebPlatform extends DemoPlatform
{
    private const MODULE = 'Web';

    private const TEMPLATE = 'DemoWeb';

    /**
     * The module, with its assets
     * @param callable(string, array<string, mixed>): void $run
     * @return array<int, array{message: string, action: callable}>
     */
    public function steps(string $templateSuffix, callable $run): array
    {
        $template = self::TEMPLATE . $templateSuffix;

        return [
            [
                'message' => 'Creating ' . self::MODULE . ' module from ' . $template,
                'action' => fn () => $run('module:generate', ['module' => self::MODULE, '--yes' => true, '--template' => $template, '--with-assets' => true]),
            ],
        ];
    }
}
