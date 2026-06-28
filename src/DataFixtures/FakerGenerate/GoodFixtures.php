<?php

namespace App\DataFixtures\FakerGenerate;

use App\Entity\Good;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;

class GoodFixtures extends Fixture implements FixtureGroupInterface
{
    private const int COUNT_GOODS = 10000;

    public function load(ObjectManager $manager): void
    {
        $faker = FakerFactory::create();

        for ($i = 0; $i < self::COUNT_GOODS; ++$i) {
            $goodName = str_replace(' ', '_', strtolower($faker->word().'_'.$faker->colorName().'_'.$i));

            $product = new Good();
            $product->setName($goodName);
            $product->setCount(rand(1, 100));
            $product->setPrice(rand(100, 1000));

            $manager->persist($product);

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
