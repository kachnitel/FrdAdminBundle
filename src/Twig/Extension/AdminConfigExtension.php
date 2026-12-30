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
    /** Source of any macro the configured theme does not define. */
    private const DEFAULT_THEME = '@KachnitelAdmin/theme/bootstrap.html.twig';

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
     * Output of the theme macro $macro: from the configured theme, else from the
     * default theme, else an empty string.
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
            '{%% import theme as configured %%}{%% import fallback as default_theme %%}'
            . '{{ configured.%1$s is defined ? configured.%1$s() : (default_theme.%1$s is defined ? default_theme.%1$s() : \'\') }}',
            $macro,
        ));

        return $this->macroTemplates[$macro]->render(['theme' => $this->theme, 'fallback' => self::DEFAULT_THEME]);
    }
}
