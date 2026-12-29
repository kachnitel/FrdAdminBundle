<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Utils;

/**
 * @internal
 */
class Text
{
    /**
     * Humanize a snake_case or camelCase identifier into a naturally readable text.
     */
    public static function humanize(string $text): string
    {
        // Handle snake_case: replace underscores with spaces
        $text = str_replace('_', ' ', $text);

        return ucfirst(trim(strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $text))));
    }

    /**
     * Convert a PascalCase short class name into a kebab-case URL slug.
     *
     * Every capital letter starts a new segment, so "APIKey" becomes "a-p-i-key".
     */
    public static function slugify(string $shortClassName): string
    {
        return strtolower((string) preg_replace('/[A-Z]/', '-$0', lcfirst($shortClassName)));
    }
}
