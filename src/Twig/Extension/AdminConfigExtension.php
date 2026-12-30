<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Extension;

use Kachnitel\AdminBundle\Twig\Runtime\AdminCssRuntime;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFunction;

/**
 * Provides admin bundle configuration as Twig globals and access to theme macros.
 *
 * @internal
 */
class AdminConfigExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ?string $baseLayout,
        private readonly string $theme,
    ) {}

    public function getGlobals(): array
    {
        return [
            'kachnitel_admin_base_layout' => $this->baseLayout,
            'kachnitel_admin_theme' => $this->theme,
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'admin_css',
                [AdminCssRuntime::class, 'css'],
                ['needs_environment' => true, 'is_safe' => ['html']]
            ),
        ];
    }
}
