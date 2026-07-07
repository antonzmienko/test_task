<?php

namespace App\DataFixtures\Sql;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class StockMovementFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly ParameterBagInterface $params,
        private readonly EntityManagerInterface $em,
        private readonly SqlFileBatchedLoader $sqlFileBatchedLoader,
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function getGroups(): array
    {
        return ['sql'];
    }

    /**
     * @inheritDoc
     */
    public function load(ObjectManager $manager): void
    {
        $conn = $this->em->getConnection();

        $conn->executeStatement('SET FOREIGN_KEY_CHECKS=0;');

        // @phpstan-ignore-next-line (because we sure that is string)
        $filePath = $this->params->get('kernel.project_dir').'/data/fixtures/stock_movement_with_top.sql';
        $this->sqlFileBatchedLoader->load($conn, $filePath, 'stock_movement');

        $this->em->flush();

        $this->em->getConnection()
            ->executeStatement('SET FOREIGN_KEY_CHECKS=1;');
    }
}
