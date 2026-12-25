<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Attribute;

use Attribute;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;

#[PHPUnit\Group('custom-columns')]
final class AdminCustomColumnTest extends TestCase
{
    #[PHPUnit\Test]
    public function itCreatesAttributeWithRequiredFieldsOnly(): void
    {
        $column = new AdminCustomColumn(
            name: 'fullName',
            template: 'admin/columns/full_name.html.twig',
        );

        $this->assertSame('fullName', $column->name);
        $this->assertSame('admin/columns/full_name.html.twig', $column->template);
        $this->assertNull($column->label);
        $this->assertNull($column->sortField);
    }

    #[PHPUnit\Test]
    public function itCreatesAttributeWithAllFields(): void
    {
        $column = new AdminCustomColumn(
            name: 'activityBadge',
            template: 'admin/columns/activity_badge.html.twig',
            label: 'Activity',
            sortField: 'lastActivity',
        );

        $this->assertSame('activityBadge', $column->name);
        $this->assertSame('admin/columns/activity_badge.html.twig', $column->template);
        $this->assertSame('Activity', $column->label);
        $this->assertSame('lastActivity', $column->sortField);
    }

    #[PHPUnit\Test]
    public function itIsRepeatableAttribute(): void
    {
        $reflection = new \ReflectionClass(AdminCustomColumn::class);
        $attrInstance = $reflection->getAttributes(Attribute::class)[0]->newInstance();

        $this->assertNotSame(0, $attrInstance->flags & Attribute::IS_REPEATABLE);
    }

    #[PHPUnit\Test]
    public function itTargetsClasses(): void
    {
        $reflection = new \ReflectionClass(AdminCustomColumn::class);
        $attrInstance = $reflection->getAttributes(Attribute::class)[0]->newInstance();

        $this->assertNotSame(0, $attrInstance->flags & Attribute::TARGET_CLASS);
    }

    #[PHPUnit\Test]
    public function sortFieldDefaultsToNull(): void
    {
        $column = new AdminCustomColumn(name: 'computed', template: 'some/template.html.twig');

        $this->assertNull($column->sortField);
    }

    #[PHPUnit\Test]
    public function labelDefaultsToNull(): void
    {
        $column = new AdminCustomColumn(name: 'computed', template: 'some/template.html.twig');

        $this->assertNull($column->label);
    }
}
