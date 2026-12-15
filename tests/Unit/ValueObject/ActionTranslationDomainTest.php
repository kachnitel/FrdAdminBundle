<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\ValueObject;

use Kachnitel\AdminBundle\Archive\ArchiveConfig;
use Kachnitel\AdminBundle\Archive\ArchiveService;
use Kachnitel\AdminBundle\BatchAction\ArchiveBatchActionProvider;
use Kachnitel\AdminBundle\RowAction\ArchiveRowActionProvider;
use Kachnitel\AdminBundle\RowAction\DefaultRowActionProvider;
use Kachnitel\AdminBundle\RowAction\InlineEditRowActionProvider;
use Kachnitel\AdminBundle\Service\AttributeHelper;
use Kachnitel\AdminBundle\Translation\AdminTranslator;
use Kachnitel\AdminBundle\ValueObject\RowAction;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('translations')]
final class ActionTranslationDomainTest extends TestCase
{
    #[PHPUnit\Test]
    public function mergingAnAttributeActionOntoABundleActionDropsTheBundleDomain(): void
    {
        $show = new RowAction(name: 'show', label: 'Show', translationDomain: AdminTranslator::DOMAIN);

        $merged = $show->merge(new RowAction(name: 'show', label: 'Preview'));

        $this->assertSame('Preview', $merged->label);
        $this->assertNull($merged->translationDomain);
    }

    #[PHPUnit\Test]
    public function mergingTwoBundleActionsKeepsTheBundleDomain(): void
    {
        $edit = new RowAction(name: 'edit', label: 'Edit', translationDomain: AdminTranslator::DOMAIN);

        $merged = $edit->merge(new RowAction(name: 'edit', label: 'Edit', translationDomain: AdminTranslator::DOMAIN));

        $this->assertSame(AdminTranslator::DOMAIN, $merged->translationDomain);
    }

    #[PHPUnit\Test]
    public function withTravelsTheDomainWithTheLabel(): void
    {
        $show = new RowAction(name: 'show', label: 'Show', translationDomain: AdminTranslator::DOMAIN);

        $this->assertSame(AdminTranslator::DOMAIN, $show->with(['icon' => 'x'])->translationDomain);
        $this->assertNull($show->with(['label' => 'Preview'])->translationDomain);
        $this->assertSame('app', $show->with(['label' => 'Preview', 'translationDomain' => 'app'])->translationDomain);
    }

    /** Known limitation (docs/TRANSLATIONS.md): the bundle confirmMessage is then looked up in the app domain. */
    #[PHPUnit\Test]
    public function labelOnlyOverrideKeepsBundleConfirmMessageButLosesBundleDomain(): void
    {
        $archive = new RowAction(name: 'archive', label: 'Archive', confirmMessage: 'Archive this item?', translationDomain: AdminTranslator::DOMAIN);

        $merged = $archive->merge(new RowAction(name: 'archive', label: 'Put away'));

        $this->assertSame('Archive this item?', $merged->confirmMessage);
        $this->assertNull($merged->translationDomain);
    }

    #[PHPUnit\Test]
    public function bundleProvidersSetTheBundleDomainOnEveryAction(): void
    {
        /** @var ArchiveService&MockObject $archive */
        $archive = $this->createMock(ArchiveService::class);
        $archive->method('resolveConfig')->willReturn(new ArchiveConfig('item.archived', 'archived', 'boolean', null));
        /** @var AttributeHelper&MockObject $helper */
        $helper = $this->createMock(AttributeHelper::class);

        $actions = [
            ...(new DefaultRowActionProvider())->getActions('X'),
            ...(new InlineEditRowActionProvider($helper))->getActions('X'),
            ...(new ArchiveRowActionProvider($archive))->getActions('X'),
            ...(new ArchiveBatchActionProvider($archive))->getActions('X'),
        ];

        $this->assertCount(6, $actions);
        foreach ($actions as $action) {
            $this->assertSame(AdminTranslator::DOMAIN, $action->translationDomain, $action->name);
        }
    }
}
