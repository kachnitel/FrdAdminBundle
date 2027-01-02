<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;

/** Archive configured, batch actions explicitly disabled. */
#[ORM\Entity]
#[Admin(
    label: 'Archivable Items Without Batch Actions',
    archiveExpression: 'item.isArchived()',
    enableBatchActions: false,
)]
class ArchivableNoBatchEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'boolean')]
    private bool $archived = false;

    public function getId(): ?int
    {
        return $this->id;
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
}
