<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\CastText;

use Doctrine\ORM\Mapping as ORM;

/** Has no label/name/title/value, so relation search auto-detection falls back to "id". */
#[ORM\Entity]
class CastTextBareParent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;
}
