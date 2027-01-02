<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;
use Symfony\Bridge\Doctrine\IdGenerator\UuidGenerator;
use Symfony\Component\Uid\Uuid;

/** UUID identifier returned as an object, plus a UUID-keyed collection. */
#[ORM\Entity]
#[Admin(label: 'Uuid Entities', enableBatchActions: true, enableInlineEdit: true, archiveExpression: 'item.isArchived()')]
class UuidEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: UuidGenerator::class)]
    #[ORM\Column(type: 'uuid', unique: true)]
    private ?Uuid $id = null;

    #[ORM\Column(length: 100)]
    private string $name = '';

    #[ORM\Column]
    private bool $archived = false;

    /** @var Collection<int, UlidEntity> */
    #[ORM\OneToMany(targetEntity: UlidEntity::class, mappedBy: 'owner')]
    #[ColumnFilter]
    private Collection $children;

    public function __construct()
    {
        $this->children = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = (string) $name;

        return $this;
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): self
    {
        $this->archived = $archived;

        return $this;
    }

    /** @return Collection<int, UlidEntity> */
    public function getChildren(): Collection
    {
        return $this->children;
    }
}
