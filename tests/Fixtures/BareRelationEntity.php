<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\ColumnFilter;

/**
 * Relation filter WITHOUT explicit searchFields, so the search field is auto-detected
 * from the target entity (see FilterMetadataProvider / EntityHelper::LABEL_PROPERTIES).
 */
#[ORM\Entity]
class BareRelationEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: LabelEntity::class)]
    #[ColumnFilter]
    private ?LabelEntity $target = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTarget(): ?LabelEntity
    {
        return $this->target;
    }
}
