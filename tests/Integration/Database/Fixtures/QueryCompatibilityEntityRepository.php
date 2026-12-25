<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Integration\Database\Fixtures;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends EntityRepository<QueryCompatibilityEntity>
 */
class QueryCompatibilityEntityRepository extends EntityRepository
{
    public function createActiveQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.active = :active')
            ->setParameter('active', true);
    }
}
