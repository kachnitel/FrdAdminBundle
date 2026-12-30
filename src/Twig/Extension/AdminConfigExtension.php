<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Twig\Extension;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TemplateWrapper;
use Twig\TwigFunction;

/**
 * Provides admin bundle configuration as Twig globals and access to theme macros.
 *
 * @internal
 */
class AdminConfigExtension extends AbstractExtension implements GlobalsInterface
{
    /** @var array<string, TemplateWrapper> */
    private array $macroTemplates = [];

    public function __construct(
        private readonly ?string $baseLayout,
        private readonly string $theme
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
            new TwigFunction('admin_css', $this->css(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * Output of the configured theme's macro $macro, or an empty string when the
     * theme does not define it, so that new macros never break a custom theme.
     *
     * @throws \InvalidArgumentException when $macro is not a valid macro name
     */
    public function css(Environment $twig, string $macro): string
    {
        // The name is compiled into a template below, so only identifiers may pass.
        if (preg_match('/^[a-z]\w*$/iD', $macro) !== 1) {
            throw new \InvalidArgumentException(sprintf('Invalid theme macro name "%s".', $macro));
        }

        $this->macroTemplates[$macro] ??= $twig->createTemplate(sprintf(
            '{%% import theme as configured %%}{{ configured.%1$s is defined ? configured.%1$s() : \'\' }}',
            $macro,
        ));

        return $this->macroTemplates[$macro]->render(['theme' => $this->theme]);
    }
}
