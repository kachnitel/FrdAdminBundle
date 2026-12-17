<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Fixtures;

use Doctrine\ORM\Mapping as ORM;
use Kachnitel\AdminBundle\Attribute\Admin;

#[ORM\Entity]
#[Admin(columns: ['dateValue', 'datetimeValue', 'datetimetzValue', 'timeValue'])]
class ImmutableDateFilterEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateValue;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $datetimeValue;

    #[ORM\Column(type: 'datetimetz_immutable')]
    private \DateTimeImmutable $datetimetzValue;

    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $timeValue;

    public function __construct()
    {
        $this->dateValue = new \DateTimeImmutable('2026-01-01');
        $this->datetimeValue = new \DateTimeImmutable('2026-01-01 12:00:00');
        $this->datetimetzValue = new \DateTimeImmutable('2026-01-01 12:00:00+00:00');
        $this->timeValue = new \DateTimeImmutable('1970-01-01 12:00:00');
    }
}