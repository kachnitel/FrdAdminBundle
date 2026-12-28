<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\Search;

use Doctrine\ORM\Mapping as ORM;

/** Nothing to show but the identifier. */
#[ORM\Entity]
class SearchBare
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;
}
