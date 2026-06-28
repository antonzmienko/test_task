<?php

namespace App\DataFixtures\Sql;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class UserFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(
        private readonly ParameterBagInterface $params,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public static function getGroups(): array
    {
        return ['sql'];
    }

    /**
     * @throws Exception
     */
    public function load(ObjectManager $manager): void
    {
        $conn = $this->em->getConnection();

        // @phpstan-ignore-next-line (because we sure that is string)
        $filePath = $this->params->get('kernel.project_dir').'/data/fixtures/user_10.sql';
        $sql = file_get_contents($filePath);

        if (false === $sql) {
            throw new \Exception('Fixture file not found by route : '.$filePath);
        }

        $conn->executeStatement($sql);

        $this->em->flush();
    }
}
