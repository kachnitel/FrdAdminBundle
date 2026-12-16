<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Extension;

use Kachnitel\AdminBundle\Twig\Extension\AdminConfigExtension;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(AdminConfigExtension::class)]
#[PHPUnit\Group('translations')]
final class AdminConfigExtensionTest extends TestCase
{
    #[PHPUnit\Test]
    public function exposesTranslationDomainGlobal(): void
    {
        $globals = (new AdminConfigExtension(null, 'theme.twig', 'app_labels'))->getGlobals();

        $this->assertSame('app_labels', $globals['kachnitel_admin_translation_domain']);
    }

    #[PHPUnit\Test]
    public function translationDomainDefaultsToMessages(): void
    {
        $globals = (new AdminConfigExtension(null, 'theme.twig'))->getGlobals();

        $this->assertSame('messages', $globals['kachnitel_admin_translation_domain']);
    }
}
