<?php

namespace App\DataFixtures\FakerGenerate;

use App\Entity\Good;
use App\Entity\StockMovement;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory as FakerFactory;

class GoodFixtures extends Fixture implements FixtureGroupInterface
{
    private const int COUNT_GOODS = 100000;

    public const array TOP_GOODS = [
        ['id' => 1, 'name' => 'top_0'],
        ['id' => 1000, 'name' => 'top_1'],
        ['id' => 2000, 'name' => 'top_2'],
        ['id' => 3000, 'name' => 'top_3'],
        ['id' => 4000, 'name' => 'top_4'],
        ['id' => 5000, 'name' => 'top_5'],
        ['id' => 6000, 'name' => 'top_6'],
        ['id' => 7000, 'name' => 'top_7'],
        ['id' => 8000, 'name' => 'top_8'],
        ['id' => 9000, 'name' => 'top_9'],
        ['id' => 10000, 'name' => 'top_10'],
        ['id' => 10000, 'name' => 'top_11'],
        ['id' => 12000, 'name' => 'top_12'],
        ['id' => 13000, 'name' => 'top_13'],
        ['id' => 14000, 'name' => 'top_14'],
        ['id' => 15000, 'name' => 'top_15'],
        ['id' => 16000, 'name' => 'top_16'],
        ['id' => 17000, 'name' => 'top_17'],
        ['id' => 18000, 'name' => 'top_18'],
        ['id' => 19000, 'name' => 'top_19'],
        ['id' => 20000, 'name' => 'top_20'],
        ['id' => 21000, 'name' => 'top_21'],
        ['id' => 22000, 'name' => 'top_22'],
        ['id' => 23000, 'name' => 'top_23'],
        ['id' => 24000, 'name' => 'top_24'],
        ['id' => 25000, 'name' => 'top_25'],
        ['id' => 26000, 'name' => 'top_26'],
        ['id' => 27000, 'name' => 'top_27'],
        ['id' => 28000, 'name' => 'top_28'],
        ['id' => 29000, 'name' => 'top_29'],
    ];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $conn = $this->em->getConnection();

        $conn->executeStatement('SET FOREIGN_KEY_CHECKS=0;');

        $faker = FakerFactory::create();

        $topGoodsIds = array_map(function ($good) {
            return $good['id'];
        }, self::TOP_GOODS);

        $topGoodsIdsToName = array_combine($topGoodsIds, self::TOP_GOODS);

        for ($i = 1; $i < self::COUNT_GOODS + 1; ++$i) {
            /** @var User $adminUser */
            $adminUser = $this->em->getReference(User::class, 1);

            $isTopGood = in_array($i, $topGoodsIds);

            $goodName = $isTopGood
                ? $topGoodsIdsToName[$i]['name']
                : str_replace(' ', '_', strtolower($faker->word().'_'.$faker->colorName().'_'.$i));

            $count = $isTopGood ? rand(100, 1000) : rand(1, 100);

            $product = new Good();
            $product->setId($i);
            $product->setName($goodName);
            $product->setCount($count);
            $product->setPrice(rand(100, 1000));

            $this->em->persist($product);

            $stockMovement = new StockMovement();
            $stockMovement->setCount($count);
            $stockMovement->setGood($product);
            $stockMovement->setUser($adminUser);
            $stockMovement->setOperationType(StockMovement::OPERATION_TYPE_INCOME);

            $this->em->persist($stockMovement);

            if (0 === $i % 1000) {
                $this->em->flush();
                $this->em->clear();
            }
        }

        $this->em->flush();
        $this->em->clear();

        $this->em->getConnection()
            ->executeStatement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public static function getGroups(): array
    {
        return ['faker_generator'];
    }
}
