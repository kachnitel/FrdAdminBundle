<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\AdminCustomColumn;
use Kachnitel\AdminBundle\Attribute\ColumnPermission;
use Kachnitel\AdminBundle\Security\AdminEntityVoter;

#[ORM\Entity]
#[ORM\Table(name: 'test_path_order')]
#[Admin(label: 'Path Orders')]
#[AdminCustomColumn(name: 'reference', template: 'test/path_order_reference.html.twig')]
class PathOrder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private string $status = 'new';

    #[ORM\Column(length: 50)]
    private string $reference = 'REF';

    #[ORM\Column]
    private int $number = 7;

    #[ORM\Column(length: 50)]
    #[ColumnPermission([AdminEntityVoter::ADMIN_SHOW => 'ROLE_MANAGER'])]
    private string $internalNote = '';

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getInternalNote(): string
    {
        return $this->internalNote;
    }

    public function setInternalNote(string $internalNote): void
    {
        $this->internalNote = $internalNote;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }
}
