<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Controller\Trait;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Tests\Fixtures\DeletableEntity;
use Kachnitel\AdminBundle\Tests\Fixtures\DeleteEntityTraitHost;
use Kachnitel\AdminBundle\Translation\AdminTranslator;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

#[PHPUnit\Group('translations')]
final class DeleteEntityTraitTranslationTest extends TestCase
{
    #[PHPUnit\Test]
    public function deleteFlashIsTranslatedWithEntityAndId(): void
    {
        /** @var TranslatorInterface&MockObject $inner */
        $inner = $this->createMock(TranslatorInterface::class);
        $inner->expects($this->once())
            ->method('trans')
            ->with('%entity% #%id% deleted.', ['%entity%' => 'DeletableEntity', '%id%' => '7'], AdminTranslator::DOMAIN)
            ->willReturn('Smazáno.');
        $host = new DeleteEntityTraitHost(new AdminTranslator($inner));

        $entity = new DeletableEntity(7);
        $host->doDelete(new Request(), $entity, $this->createStub(EntityManagerInterface::class), new Response());

        $this->assertSame([['success', 'Smazáno.']], $host->flashes);
    }
}
