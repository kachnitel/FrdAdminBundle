<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;

#[ORM\Entity]
#[ORM\Table(name: 'test_path_line_item')]
#[Admin(label: 'Path Line Items', columns: ['id', 'order.status'])]
class PathLineItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    private ?PathOrder $order = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): ?PathOrder
    {
        return $this->order;
    }

    public function setOrder(?PathOrder $order): void
    {
        $this->order = $order;
    }
}
