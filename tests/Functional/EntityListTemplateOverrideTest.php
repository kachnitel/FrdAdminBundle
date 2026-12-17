<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Functional;

use Kachnitel\AdminBundle\Tests\Fixtures\TestEntity;

final class EntityListTemplateOverrideTest extends ComponentTestCase
{
    protected static function getKernelClass(): string
    {
        return EntityListTemplateOverrideTestKernel::class;
    }

    public function testApplicationTemplateOverrideIsUsed(): void
    {
        $testComponent = $this->createLiveComponent(
            name: 'K:Admin:EntityList',
            data: ['entityClass' => TestEntity::class, 'entityShortClass' => 'TestEntity'],
        );

        $rendered = (string) $testComponent->render();

        $this->assertStringContainsString('<!-- TEST_OVERRIDE:ENTITY_LIST -->', $rendered);
        $this->assertStringContainsString('<table', $rendered);
        $this->assertStringContainsString('Search…', $rendered);
    }
}
