<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\CastText;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;

#[ORM\Entity]
class CastTextParent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name = '';

    /** @var Collection<int, CastTextChild> */
    #[ORM\OneToMany(targetEntity: CastTextChild::class, mappedBy: 'parent')]
    #[ColumnFilter(excludeFromGlobalSearch: false)]
    public Collection $children;

    /** @var Collection<int, CastTextChild> not opted into global search */
    #[ORM\ManyToMany(targetEntity: CastTextChild::class)]
    public Collection $related;

    public function __construct()
    {
        $this->children = new ArrayCollection();
        $this->related = new ArrayCollection();
    }
}
