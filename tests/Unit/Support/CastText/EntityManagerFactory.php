<?php

declare(strict_types=1);

namespace Kachnitel\AdminBundle\Tests\Unit\Support\CastText;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

/** In-memory SQLite EntityManager mapping only the fixtures of one directory. */
final class EntityManagerFactory
{
    public static function create(string $directory = __DIR__): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfiguration([$directory], true);
        $config->enableNativeLazyObjects(true);
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);

        return new EntityManager($connection, $config);
    }
}
