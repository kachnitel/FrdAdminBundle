<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Translation;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Single place for bundle-owned strings. Ids are English source strings with
 * %name% placeholders; without a translator (or catalog) the id is the text.
 */
final class AdminTranslator
{
    public const DOMAIN = 'KachnitelAdminBundle';

    public function __construct(private readonly ?TranslatorInterface $translator = null) {}

    /** @param array<string, scalar> $params */
    public function trans(string $id, array $params = []): string
    {
        return $this->translator?->trans($id, $params, self::DOMAIN) ?? strtr($id, $params);
    }
}
