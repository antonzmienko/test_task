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
        private readonly SqlFileBatchedLoader $sqlFileBatchedLoader,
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
        $this->sqlFileBatchedLoader->load($conn, $filePath, 'user');

        $this->em->flush();
    }
}
