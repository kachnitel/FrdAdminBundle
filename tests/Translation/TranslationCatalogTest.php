<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Translation;

use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

/**
 * Guard: every bundle-owned id used in templates/ and src/ is a literal, is looked up
 * in the KachnitelAdminBundle domain, and exists in the Czech catalog (and vice versa).
 */
#[PHPUnit\Group('translations')]
final class TranslationCatalogTest extends TestCase
{
    private const ROOT = __DIR__ . '/../..';
    private const DOMAIN = 'KachnitelAdminBundle';
    private const STRING = '(?:\'((?:[^\'\\\\]++|\\\\.)*+)\'|"((?:[^"\\\\]++|\\\\.)*+)")';

    #[PHPUnit\Test]
    public function idsAreLiteral(): void
    {
        $bad = [];
        foreach ($this->files('templates', 'twig') as $file => $code) {
            // saveError holds a source id produced by adminTrans() callers; calls with an explicit domain
            // translate developer-supplied labels.
            $all = preg_match_all('/\|\s*trans\b(?!\(\s*\{[^{}]*\}\s*,)/', str_replace('saveError|trans', '', $code));
            $literal = preg_match_all('/' . self::STRING . '\s*\|\s*trans\b(?!\(\s*\{[^{}]*\}\s*,)/', $code);
            if ($all !== $literal) {
                $bad[] = $file;
            }
        }
        foreach ($this->files('src', 'php') as $file => $code) {
            // Delegating wrappers take the id as a variable by design.
            if (!str_ends_with($file, 'Translation/AdminTranslator.php') && !str_ends_with($file, 'AdminFormComponentTrait.php')
                && preg_match('/(?<!function )(?:adminTrans|->trans)\(\s*(?![\'"])/', $code)) {
                $bad[] = $file;
            }
        }

        $this->assertSame([], $bad, "Translation ids must be string literals:\n" . implode("\n", $bad));
    }

    #[PHPUnit\Test]
    public function templatesDeclareBundleDomain(): void
    {
        $bad = [];
        foreach ($this->files('templates', 'twig') as $file => $code) {
            $hasDirective = str_contains($code, "{% trans_default_domain '" . self::DOMAIN . "' %}");
            $unscoped = preg_match('/\|\s*trans\b(?!\(\s*\{[^{}]*\}\s*,)/', $code);
            if ($unscoped && !$hasDirective) {
                $bad[] = $file;
            }
        }

        $this->assertSame([], $bad, "Templates using |trans need trans_default_domain '" . self::DOMAIN . "':\n" . implode("\n", $bad));
    }

    #[PHPUnit\Test]
    public function czechCatalogMatchesUsedIds(): void
    {
        $used = $this->usedIds();
        $catalog = $this->catalog();

        $missing = array_values(array_diff($used, array_keys($catalog)));
        $stale = array_values(array_diff(array_keys($catalog), $used));
        $badPlaceholders = [];
        foreach ($catalog as $source => $target) {
            if ($target !== '' && $this->placeholders($source) !== $this->placeholders($target)) {
                $badPlaceholders[$source] = $target;
            }
        }

        $this->assertSame([], $stale, "Stale ids in cs catalog:\n" . implode("\n", $stale));
        $this->assertSame([], array_keys($badPlaceholders), 'cs targets must keep the source placeholders');
        $this->assertSame([], $missing, "Add to translations/KachnitelAdminBundle.cs.xlf:\n" . implode("\n", array_map($this->unit(...), $missing)));
    }

    /** @return list<string> */
    private function usedIds(): array
    {
        $ids = [];
        $patterns = [
            'templates' => ['twig', '/' . self::STRING . '\s*\|\s*trans\b(?!\(\s*\{[^{}]*\}\s*,)/'],
            'src' => ['php', '/(?:adminTrans|->trans)\(\s*' . self::STRING . '/'],
        ];
        foreach ($patterns as $dir => [$ext, $regex]) {
            foreach ($this->files($dir, $ext) as $code) {
                preg_match_all($regex, $code, $m);
                foreach ($m[1] as $i => $single) {
                    $ids[] = stripslashes($single !== '' ? $single : $m[2][$i]);
                }
            }
        }

        // Bundle-provided actions: label/confirmMessage literals in classes that set the bundle domain.
        foreach ($this->files('src', 'php') as $code) {
            if (str_contains($code, 'translationDomain: AdminTranslator::DOMAIN')) {
                preg_match_all('/(?:label|confirmMessage):\s*' . self::STRING . '/', $code, $m);
                foreach ($m[1] as $i => $single) {
                    $ids[] = stripslashes($single !== '' ? $single : $m[2][$i]);
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return array<string, string> source => target */
    private function catalog(): array
    {
        $xml = new \DOMDocument();
        $xml->load(self::ROOT . '/translations/KachnitelAdminBundle.cs.xlf');
        $ns = 'urn:oasis:names:tc:xliff:document:2.0';

        $catalog = [];
        foreach ($xml->getElementsByTagNameNS($ns, 'segment') as $segment) {
            $catalog[$segment->getElementsByTagNameNS($ns, 'source')->item(0)?->textContent ?? ''] =
                $segment->getElementsByTagNameNS($ns, 'target')->item(0)?->textContent ?? '';
        }

        return $catalog;
    }

    private function unit(string $id): string
    {
        $esc = htmlspecialchars($id, ENT_XML1 | ENT_QUOTES);

        return sprintf('<unit id="u%s"><segment><source>%s</source><target>%s</target></segment></unit>', substr(sha1($id), 0, 8), $esc, $esc);
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/%\w+%/', $text, $m);
        sort($m[0]);

        return $m[0];
    }

    /** @return \Generator<string, string> path => contents */
    private function files(string $dir, string $ext): \Generator
    {
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && str_ends_with($file->getFilename(), '.' . $ext)) {
                yield $file->getPathname() => (string) file_get_contents($file->getPathname());
            }
        }
    }
}
