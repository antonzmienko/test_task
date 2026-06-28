<?php

namespace App\DataFixtures\FakerGenerate;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;

class UserFixtures extends Fixture implements FixtureGroupInterface
{
    private const int COUNT_USERS = 10;

    public function load(ObjectManager $manager): void
    {
        $faker = FakerFactory::create();

        $adminUser = new User();
        $adminUser->setName('Admin');
        $manager->persist($adminUser);

        for ($i = 0; $i < (self::COUNT_USERS - 1); ++$i) {
            $user = new User();
            $user->setName($faker->firstName());

            $manager->persist($user);

            if (0 === $i % 1000) {
                $manager->flush();
                $manager->clear();
            }
        }

        $manager->flush();
        $manager->clear();
    }

    public static function getGroups(): array
    {
        return ['faker_generator'];
    }
}
