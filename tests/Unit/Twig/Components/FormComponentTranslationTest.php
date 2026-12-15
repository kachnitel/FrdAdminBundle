<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Twig\Components;

use Doctrine\ORM\EntityManagerInterface;
use Kachnitel\AdminBundle\Translation\AdminTranslator;
use Kachnitel\AdminBundle\Twig\Components\InlineEntityForm;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[PHPUnit\Group('translations')]
final class FormComponentTranslationTest extends TestCase
{
    private function form(?TranslatorInterface $translator): InlineEntityFormTranslationDouble
    {
        $form = new InlineEntityFormTranslationDouble(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(FormFactoryInterface::class),
        );
        if ($translator !== null) {
            $form->setAdminTranslator(new AdminTranslator($translator));
        }

        return $form;
    }

    #[PHPUnit\Test]
    public function adminTransIsIdentityWhenNoTranslatorWasInjected(): void
    {
        $this->assertSame('Saved successfully!', $this->form(null)->exposedTrans('Saved successfully!'));
    }

    #[PHPUnit\Test]
    public function adminTransDelegatesToInjectedTranslatorInBundleDomain(): void
    {
        /** @var TranslatorInterface&MockObject $translator */
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->expects($this->once())->method('trans')
            ->with('Saved successfully!', [], AdminTranslator::DOMAIN)
            ->willReturn('Uloženo!');

        $this->assertSame('Uloženo!', $this->form($translator)->exposedTrans('Saved successfully!'));
    }
}

/** @extends InlineEntityForm<object|null> */
class InlineEntityFormTranslationDouble extends InlineEntityForm
{
    public function exposedTrans(string $id): string
    {
        return $this->adminTrans($id);
    }
}
