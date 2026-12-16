<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\DependencyInjection;

use Kachnitel\AdminBundle\Tests\Functional\TestKernel;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('translations')]
final class TranslationConfigTest extends TestCase
{
    #[PHPUnit\Test]
    public function translationDomainParameterDefaultsToMessages(): void
    {
        $kernel = new TestKernel('test', true);
        $kernel->boot();

        try {
            $this->assertSame('messages', $kernel->getContainer()->getParameter('kachnitel_admin.translation_domain'));
        } finally {
            $kernel->shutdown();
        }
    }
}
