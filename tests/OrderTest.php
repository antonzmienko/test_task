<?php

namespace App\Tests;

use App\Entity\Good;
use App\Entity\OrderGood;
use App\Repository\GoodRepository;
use App\Repository\OrderGoodRepository;
use App\Repository\OrderRepository;
use App\Repository\StockMovementRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OrderTest extends WebTestCase
{
    // data/fixtures/good_10000.sql
    private const int GOOD_ONE_ID = 1;
    private const int GOOD_ONE_INITIAL_COUNT = 643;
    private const int GOOD_ONE_PRICE = 508;
    private const int GOOD_TWO_ID = 2;
    private const int GOOD_TWO_INITIAL_COUNT = 31;
    private const int GOOD_TWO_PRICE = 690;

    private const int INITIAL_STOCK_MOVEMENT_COUNT = 100_000;

    private KernelBrowser $apiClient;
    private GoodRepository $goodRepository;
    private OrderRepository $orderRepository;
    private OrderGoodRepository $orderGoodRepository;
    private StockMovementRepository $stockMovementRepository;

    public function setUp(): void
    {
        $this->apiClient = static::createClient();
        $container = static::getContainer();

        /** @var GoodRepository $goodRepository */
        $goodRepository = $container->get(GoodRepository::class);
        $this->goodRepository = $goodRepository;

        /** @var OrderRepository $orderRepository */
        $orderRepository = $container->get(OrderRepository::class);
        $this->orderRepository = $orderRepository;

        /** @var OrderGoodRepository $orderGoodRepository */
        $orderGoodRepository = $container->get(OrderGoodRepository::class);
        $this->orderGoodRepository = $orderGoodRepository;

        /** @var StockMovementRepository $stockMovementRepository */
        $stockMovementRepository = $container->get(StockMovementRepository::class);
        $this->stockMovementRepository = $stockMovementRepository;
    }

    public function testMakeOrderSuccess(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 3],
                ['id' => self::GOOD_TWO_ID, 'count' => 4],
            ],
        ]);

        $this->assertSuccessfulOrderResponse();

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);

        $this->assertEquals(640, $goodOne->getCount());
        $this->assertEquals(27, $goodTwo->getCount());

        $countOrders = $this->orderRepository->countAllOrders();
        $this->assertEquals(1, $countOrders);

        $countStockMovements = $this->stockMovementRepository->countAllStockMovements();
        $this->assertEquals(self::INITIAL_STOCK_MOVEMENT_COUNT + 2, $countStockMovements);
    }

    public function testMakeOrderNotEnoughGoods(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 700],
                ['id' => self::GOOD_TWO_ID, 'count' => 4],
            ],
        ]);

        $this->assertInsufficientStockResponse();
        $this->assertHasNotEnoughGoodCount(self::GOOD_ONE_ID);

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(self::GOOD_ONE_INITIAL_COUNT, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(self::GOOD_TWO_INITIAL_COUNT, $goodTwo->getCount());

        $this->assertNoSideEffects();
    }

    public function testDoubleGoodsInOrder(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 3],
                ['id' => self::GOOD_ONE_ID, 'count' => 2],
                ['id' => self::GOOD_TWO_ID, 'count' => 4],
            ],
        ]);

        $this->assertSuccessfulOrderResponse();

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(638, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(27, $goodTwo->getCount());

        $countOrders = $this->orderRepository->countAllOrders();
        $this->assertEquals(1, $countOrders);

        $countStockMovements = $this->stockMovementRepository->countAllStockMovements();
        $this->assertEquals(self::INITIAL_STOCK_MOVEMENT_COUNT + 2, $countStockMovements);
    }

    public function testDoubleGoodsInOrderNotEnoughGoods(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 600],
                ['id' => self::GOOD_ONE_ID, 'count' => 100],
                ['id' => self::GOOD_TWO_ID, 'count' => 4],
            ],
        ]);

        $this->assertInsufficientStockResponse();
        $this->assertHasNotEnoughGoodCount(self::GOOD_ONE_ID);

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(self::GOOD_ONE_INITIAL_COUNT, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(self::GOOD_TWO_INITIAL_COUNT, $goodTwo->getCount());

        $this->assertNoSideEffects();
    }

    public function testMakeOrderExactStockSuccess(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => self::GOOD_ONE_INITIAL_COUNT],
            ],
        ]);

        $this->assertSuccessfulOrderResponse();
        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(0, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(self::GOOD_TWO_INITIAL_COUNT, $goodTwo->getCount());

        $this->assertEquals(1, $this->orderRepository->countAllOrders());
        $this->assertEquals(self::INITIAL_STOCK_MOVEMENT_COUNT + 1, $this->stockMovementRepository->countAllStockMovements());
    }

    public function testOrderPersistedCorrectlyOnSuccess(): void
    {
        $orderData = [
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 3],
                ['id' => self::GOOD_TWO_ID, 'count' => 4],
            ],
        ];

        $this->postOrder($orderData);
        $this->assertSuccessfulOrderResponse();

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $responseData = json_decode($content, true);
        $orderId = $responseData['result']['id'];

        $order = $this->orderRepository->find($orderId);
        $this->assertNotNull($order);
        $this->assertEquals(1, $order->getUser()?->getId());
        $this->assertEquals(3 * self::GOOD_ONE_PRICE + 4 * self::GOOD_TWO_PRICE, $order->getTotalPrice());

        $orderGoods = $this->orderGoodRepository->findByOrderId($orderId);
        $this->assertCount(2, $orderGoods);

        $orderGoodsByGoodId = [];
        foreach ($orderGoods as $orderGood) {
            if ($goodId = $orderGood->getGood()?->getId()) {
                $orderGoodsByGoodId[$goodId] = $orderGood;
            }
        }

        $this->assertArrayHasKey(self::GOOD_ONE_ID, $orderGoodsByGoodId);
        $this->assertArrayHasKey(self::GOOD_TWO_ID, $orderGoodsByGoodId);

        $this->assertOrderGood($orderGoodsByGoodId[self::GOOD_ONE_ID], self::GOOD_ONE_ID, 3, self::GOOD_ONE_PRICE);
        $this->assertOrderGood($orderGoodsByGoodId[self::GOOD_TWO_ID], self::GOOD_TWO_ID, 4, self::GOOD_TWO_PRICE);
    }

    public function testTwoConsecutiveOrdersHaveDifferentIds(): void
    {
        $orderData = [
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => 1],
            ],
        ];

        $this->postOrder($orderData);
        $this->assertSuccessfulOrderResponse();

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $firstResponse = json_decode($content, true);
        $firstOrderId = $firstResponse['result']['id'];

        $this->postOrder($orderData);
        $this->assertSuccessfulOrderResponse();

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $secondResponse = json_decode($content, true);
        $secondOrderId = $secondResponse['result']['id'];

        $this->assertNotEquals($firstOrderId, $secondOrderId);
    }

    public function testMakeOrderOneOverStockFails(): void
    {
        $this->postOrder([
            'userId' => 1,
            'goods' => [
                ['id' => self::GOOD_ONE_ID, 'count' => self::GOOD_ONE_INITIAL_COUNT + 1],
            ],
        ]);

        $this->assertInsufficientStockResponse();
        $this->assertHasNotEnoughGoodCount(self::GOOD_ONE_ID);

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(self::GOOD_ONE_INITIAL_COUNT, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(self::GOOD_TWO_INITIAL_COUNT, $goodTwo->getCount());

        $this->assertNoSideEffects();
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('invalidOrderDataProvider')]
    public function testMakeOrderValidationErrors(array $payload, int $expectedStatus): void
    {
        $this->postOrder($payload);

        $this->assertResponseStatusCodeSame($expectedStatus);
        $this->assertInsufficientStockResponse();

        /** @var Good $goodOne */
        $goodOne = $this->goodRepository->find(1);
        $this->assertEquals(self::GOOD_ONE_INITIAL_COUNT, $goodOne->getCount());

        /** @var Good $goodTwo */
        $goodTwo = $this->goodRepository->find(2);
        $this->assertEquals(self::GOOD_TWO_INITIAL_COUNT, $goodTwo->getCount());

        $this->assertNoSideEffects();
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: int}>
     */
    public static function invalidOrderDataProvider(): array
    {
        return [
            'empty goods' => [
                ['userId' => 1, 'goods' => []],
                400,
            ],
            'count zero' => [
                ['userId' => 1, 'goods' => [['id' => self::GOOD_ONE_ID, 'count' => 0]]],
                400,
            ],
            'negative count' => [
                ['userId' => 1, 'goods' => [['id' => self::GOOD_ONE_ID, 'count' => -1]]],
                400,
            ],
            'missing userId' => [
                ['goods' => [['id' => self::GOOD_ONE_ID, 'count' => 1]]],
                400,
            ],
            'missing goods' => [
                ['userId' => 1],
                400,
            ],
            'nonexistent userId' => [
                ['userId' => 999, 'goods' => [['id' => self::GOOD_ONE_ID, 'count' => 1]]],
                400,
            ],
            'nonexistent good id' => [
                ['userId' => 1, 'goods' => [['id' => 999999, 'count' => 1]]],
                400,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $orderData
     */
    private function postOrder(array $orderData): void
    {
        /** @var non-empty-string $content */
        $content = json_encode($orderData);

        $this->apiClient->request(
            'POST',
            '/api/order',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $content,
        );
    }

    private function assertSuccessfulOrderResponse(): void
    {
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
        $this->assertResponseStatusCodeSame(201);

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $responseData = json_decode($content, true);
        $this->assertArrayHasKey('result', $responseData);
        $this->assertArrayHasKey('id', $responseData['result']);
        $this->assertIsInt($responseData['result']['id']);
        $this->assertGreaterThan(0, $responseData['result']['id']);
    }

    private function assertInsufficientStockResponse(): void
    {
        $this->assertResponseStatusCodeSame(400);
        $this->assertResponseHeaderSame('content-type', 'application/json');

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $responseData = json_decode($content, true);
        $this->assertArrayHasKey('result', $responseData);
        $this->assertArrayHasKey('messages', $responseData);
    }

    private function assertHasNotEnoughGoodCount(int $goodId): void
    {
        $this->assertResponseHeaderSame('content-type', 'application/json');

        /** @var string $content */
        $content = $this->apiClient->getResponse()->getContent();
        $responseData = json_decode($content, true);

        $assertFlag = false;
        foreach ($responseData['messages'] as $message) {
            if ("Good $goodId is out of stock" === $message) {
                $assertFlag = true;
            }
        }
        $this->assertTrue($assertFlag);
    }

    private function assertNoSideEffects(): void
    {
        $this->assertEquals(0, $this->orderRepository->countAllOrders());
        $this->assertEquals(self::INITIAL_STOCK_MOVEMENT_COUNT, $this->stockMovementRepository->countAllStockMovements());
    }

    private function assertOrderGood(OrderGood $orderGood, int $goodId, int $count, int $price): void
    {
        $this->assertEquals($goodId, $orderGood->getGood()?->getId());
        $this->assertEquals($count, $orderGood->getCount());
        $this->assertEquals($price, $orderGood->getPrice());
    }
}
