<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\Search;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;

/** Declares a private collection, which only reflection on this class can see. */
#[ORM\MappedSuperclass]
abstract class SearchBase
{
    /** @var Collection<int, SearchLabel> */
    #[ORM\ManyToMany(targetEntity: SearchLabel::class)]
    #[ORM\JoinTable(name: 'search_order_labels')]
    #[ColumnFilter(excludeFromGlobalSearch: false)]
    private Collection $labels;

    public function __construct()
    {
        $this->labels = new ArrayCollection();
    }

    /** @return Collection<int, SearchLabel> */
    public function getLabels(): Collection
    {
        return $this->labels;
    }
}
