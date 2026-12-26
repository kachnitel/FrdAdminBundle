<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;

/**
 * Related columns with a hidden target field and every kind of template override.
 */
#[ORM\Entity]
#[ORM\Table(name: 'test_path_invoice')]
#[Admin(label: 'Path Invoices', columns: ['id', 'order.status', 'order.reference', 'order.number', 'order.internalNote'])]
#[AdminCustomColumn(name: 'order.status', template: 'test/path_invoice_status.html.twig')]
class PathInvoice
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
