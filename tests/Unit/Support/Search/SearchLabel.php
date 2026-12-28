<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\Search;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SearchLabel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name = '';
}
