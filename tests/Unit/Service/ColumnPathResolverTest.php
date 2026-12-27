<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\ColumnPath\InvalidColumnPathException;
use Kachnitel\AdminBundle\Service\ColumnPathResolver;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('related-columns')]
final class ColumnPathResolverTest extends TestCase
{
    #[PHPUnit\Test]
    public function rejectsToManyAssociation(): void
    {
        $this->expectException(InvalidColumnPathException::class);
        $this->expectExceptionMessage('to-many');

        $this->resolver(\stdClass::class, toMany: true)->resolve(\stdClass::class, 'items.name');
    }

    #[PHPUnit\Test]
    public function rejectsPathIntoObjectAuthEntity(): void
    {
        $this->expectException(InvalidColumnPathException::class);
        $this->expectExceptionMessage('object-level authorization');

        $this->resolver(ObjectAuthTarget::class)->resolve(\stdClass::class, 'order.status');
    }

    #[PHPUnit\Test]
    public function rejectsUnknownSegment(): void
    {
        $this->expectException(InvalidColumnPathException::class);

        $metadata = $this->createStub(ClassMetadata::class);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($metadata);

        (new ColumnPathResolver($em))->resolve(\stdClass::class, 'nope.status');
    }

    /**
     * @param class-string $target
     */
    private function resolver(string $target, bool $toMany = false): ColumnPathResolver
    {
        $metadata = $this->createStub(ClassMetadata::class);
        $metadata->method('hasAssociation')->willReturn(true);
        $metadata->method('isCollectionValuedAssociation')->willReturn($toMany);
        $metadata->method('getAssociationTargetClass')->willReturn($target);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getClassMetadata')->willReturn($metadata);

        return new ColumnPathResolver($em);
    }

    #[PHPUnit\Test]
    public function pathMayEndInARelationToAClassWithoutAdminMetadata(): void
    {
        $path = $this->resolver('App\\Entity\\Missing')->resolve(\stdClass::class, 'order.customer');

        self::assertTrue($path->leafIsAssociation);
        self::assertSame('customer', $path->leaf);
        self::assertSame([['class' => \stdClass::class, 'property' => 'order']], $path->associations);
    }
}

#[Admin(enableObjectAuth: true)]
final class ObjectAuthTarget {}
