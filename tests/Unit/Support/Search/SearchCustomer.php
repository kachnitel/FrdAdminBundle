<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\Search;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SearchCustomer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\Column]
    public string $name = '';

    #[ORM\Column]
    public string $email = '';

    #[ORM\Column]
    public int $age = 0;

    #[ORM\ManyToOne(targetEntity: SearchLabel::class)]
    public ?SearchLabel $country = null;
}
