<?php

namespace App\Console\Command;

use App\DataFixtures\FakerGenerate\GoodFixtures;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:generate-load-test-data')]
readonly class GenerateLoadTestData
{
    public function __construct(
        public KernelInterface $kernel,
        public UserRepository $userRepository,
    ) {
    }

    /**
     * @description генерирация заказов с пересекаюзимися товарами для нагрузочного тестирования. Длительность нагрузочного тестирования 5 мин.
     * Предпо   логаемая нагрузка 200 RPS.
     * --------------------------------------------------
     * Кол-во запросов: 60 000
     * С товарами по 1 шт. (60%): 36000
     * С товарами по 5 шт. (1 товар из ТОП) (20%): 12000
     * С товарами по 10 шт.(2 товара из ТОП) (15%): 9000
     * С товарами по 100 шт.(20 товаров из ТОП) (5%): 3000
     * --------------------------------------------------
     * Для тестирования пересечений по товарам целенаправленно используются ТОП товары.
     */
    public function __invoke(): int
    {
        $filePath = $this->kernel->getProjectDir().'/data/jmeter/orders.csv';
        $file = fopen($filePath, 'w');

        if (false === $file) {
            throw new \RuntimeException('Cannot open file for writing: '.$filePath);
        }

        fputcsv($file, ['userId', 'goods'], ';');

        $userIds = $this->userRepository->getAllIds();

        for ($i = 0; $i < 36_000; ++$i) {
            $goods = json_encode([
                ['id' => rand(1, 100_000), 'count' => rand(1, 10)],
            ]);

            $userArrRandomKey = array_rand($userIds);
            $userId = $userIds[$userArrRandomKey]['id'];

            fputcsv($file, [
                $userId,
                $goods,
            ], ';');
        }

        for ($i = 0; $i < 12_000; ++$i) {
            $generatedGoods = [];
            for ($j = 0; $j < 4; ++$j) {
                $generatedGoods[] = ['id' => rand(1, 100_000), 'count' => rand(1, 10)];
            }

            $randomTopGoodKey = array_rand(GoodFixtures::TOP_GOODS);
            $topGoodId = GoodFixtures::TOP_GOODS[$randomTopGoodKey]['id'];
            $generatedGoods[] = ['id' => $topGoodId, 'count' => rand(1, 10)];

            $userArrRandomKey = array_rand($userIds);
            $userId = $userIds[$userArrRandomKey]['id'];

            fputcsv($file, [
                $userId,
                json_encode($generatedGoods),
            ], ';');
        }

        for ($i = 0; $i < 9_000; ++$i) {
            $generatedGoods = [];
            for ($j = 0; $j < 8; ++$j) {
                $generatedGoods[] = ['id' => rand(1, 100_000), 'count' => rand(1, 10)];
            }
            for ($j = 0; $j < 2; ++$j) {
                $randomTopGoodKey = array_rand(GoodFixtures::TOP_GOODS);
                $topGoodId = GoodFixtures::TOP_GOODS[$randomTopGoodKey]['id'];
                $generatedGoods[] = ['id' => $topGoodId, 'count' => rand(1, 10)];
            }

            $userArrRandomKey = array_rand($userIds);
            $userId = $userIds[$userArrRandomKey]['id'];

            fputcsv($file, [
                $userId,
                json_encode($generatedGoods),
            ], ';');
        }

        for ($i = 0; $i < 3_000; ++$i) {
            $generatedGoods = [];
            for ($j = 0; $j < 80; ++$j) {
                $generatedGoods[] = ['id' => rand(1, 100_000), 'count' => rand(1, 10)];
            }
            for ($j = 0; $j < 20; ++$j) {
                $randomTopGoodKey = array_rand(GoodFixtures::TOP_GOODS);
                $topGoodId = GoodFixtures::TOP_GOODS[$randomTopGoodKey]['id'];
                $generatedGoods[] = ['id' => $topGoodId, 'count' => rand(1, 10)];
            }

            $userArrRandomKey = array_rand($userIds);
            $userId = $userIds[$userArrRandomKey]['id'];

            fputcsv($file, [
                $userId,
                json_encode($generatedGoods),
            ], ';');
        }

        fclose($file);

        return Command::SUCCESS;
    }
}
