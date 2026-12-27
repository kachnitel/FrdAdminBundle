<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\CastText;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;

#[ORM\Entity]
class CastTextChild
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    public array $roles = [];

    #[ORM\Column]
    public string $name = '';

    #[ORM\ManyToOne(targetEntity: CastTextParent::class, inversedBy: 'children')]
    public ?CastTextParent $parent = null;

    #[ORM\ManyToOne(targetEntity: CastTextBareParent::class)]
    public ?CastTextBareParent $bare = null;

    #[ORM\ManyToOne(targetEntity: CastTextBareParent::class)]
    #[ColumnFilter(searchFields: ['id'])]
    public ?CastTextBareParent $explicitBare = null;

    #[ORM\ManyToOne(targetEntity: CastTextGuarded::class)]
    #[ColumnFilter(searchFields: ['name'])]
    public ?CastTextGuarded $guarded = null;

    #[ORM\ManyToOne(targetEntity: CastTextGuarded::class)]
    public ?CastTextGuarded $guardedDefault = null;
}
