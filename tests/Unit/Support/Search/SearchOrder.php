<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\Search;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;

#[ORM\Entity]
#[Admin(columns: [
    'id', 'title', 'customer', 'customer.name', 'customer.email', 'customer.age', 'customer.country',
    'bare', 'bareById', 'labels', 'ignored',
])]
class SearchOrder extends SearchBase
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $title = '';

    /** Not a listed column */
    #[ORM\Column]
    public string $secret = '';

    #[ORM\ManyToOne(targetEntity: SearchCustomer::class)]
    public ?SearchCustomer $customer = null;

    #[ORM\ManyToOne(targetEntity: SearchBare::class)]
    public ?SearchBare $bare = null;

    #[ORM\ManyToOne(targetEntity: SearchBare::class)]
    #[ColumnFilter(searchFields: ['id'])]
    public ?SearchBare $bareById = null;

    /** Not a listed column */
    #[ORM\ManyToOne(targetEntity: SearchCustomer::class)]
    public ?SearchCustomer $unlisted = null;

    /** @var Collection<int, SearchLabel> not opted into global search */
    #[ORM\ManyToMany(targetEntity: SearchLabel::class)]
    #[ORM\JoinTable(name: 'search_order_ignored')]
    public Collection $ignored;

    public function __construct()
    {
        parent::__construct();
        $this->ignored = new ArrayCollection();
    }
}
