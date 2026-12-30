<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Extension;

use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Bundle templates reach theme macros only through admin_css(), so that adding a
 * macro never breaks a custom theme.
 */
#[PHPUnit\CoversNothing]
#[PHPUnit\Group('theme')]
final class ThemeMacroUsageTest extends TestCase
{
    private const TEMPLATES = __DIR__ . '/../../../../templates';

    public function testTemplatesDoNotImportTheThemeDirectly(): void
    {
        $offenders = [];
        foreach ($this->templates() as $path => $source) {
            if (preg_match('/\bimport\s+kachnitel_admin_theme\b/', $source) === 1) {
                $offenders[] = $path;
            }
        }

        $this->assertSame([], $offenders, "Use admin_css('name') instead of importing the theme.");
    }

    /**
     * admin_css() renders an unknown name as an empty string, so typos need catching here.
     */
    #[PHPUnit\TestWith(['bootstrap'])]
    #[PHPUnit\TestWith(['tailwind'])]
    public function testEveryMacroUsedByTemplatesExistsInBuiltInTheme(string $theme): void
    {
        $source = (string) file_get_contents(self::TEMPLATES . '/theme/' . $theme . '.html.twig');
        preg_match_all('/\{%-?\s*macro\s+(\w+)\(/', $source, $defined);

        $used = [];
        foreach ($this->templates() as $template) {
            preg_match_all("/\badmin_css\('(\w+)'\)/", $template, $calls);
            $used = [...$used, ...$calls[1]];
        }

        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff(array_unique($used), $defined[1])));
    }

    /**
     * Every bundle template except the themes themselves, without Twig comments.
     *
     * @return iterable<string, string>
     */
    private function templates(): iterable
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(self::TEMPLATES, \FilesystemIterator::SKIP_DOTS)
        );

        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $path = $file->getPathname();
            if (str_contains($path, '/templates/theme/')) {
                continue;
            }

            yield $path => (string) preg_replace('/\{#.*?#\}/s', '', (string) file_get_contents($path));
        }
    }
}
