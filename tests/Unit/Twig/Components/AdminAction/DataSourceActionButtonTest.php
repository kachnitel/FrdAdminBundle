<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Components\AdminAction;

use Kachnitel\AdminBundle\DataSource\DataSourceRegistry;
use Kachnitel\AdminBundle\Service\EntityListBatchService;
use Kachnitel\AdminBundle\Twig\Components\AdminAction\DataSourceActionButton;
use Kachnitel\DataSourceContracts\DataSourceInterface;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\CoversClass(DataSourceActionButton::class)]
#[PHPUnit\Group('batch-actions')]
final class DataSourceActionButtonTest extends TestCase
{
    /** The batch actions bar passes null for lists addressed by entity class. */
    public function testResolvesTheSourceWithoutADataSourceId(): void
    {
        /** @var DataSourceRegistry&MockObject $registry */
        $registry = $this->createMock(DataSourceRegistry::class);
        $registry->expects($this->once())
            ->method('resolve')
            ->with(null, 'Product', 'App\Entity\Product')
            ->willReturn($this->createStub(DataSourceInterface::class));

        $button = new DataSourceActionButton($this->createStub(EntityListBatchService::class), $registry);
        $button->dataSourceId = null;
        $button->entityShortClass = 'Product';
        $button->entityClass = 'App\Entity\Product';

        $this->assertNull($button->getAction());
    }
}
