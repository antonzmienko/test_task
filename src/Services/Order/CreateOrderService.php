<?php

namespace App\Services\Order;

use App\Entity\Good;
use App\Entity\Order;
use App\Entity\OrderGood;
use App\Entity\User;
use App\Http\Input\OrderItemInput;
use App\Services\Good\UpdateGoodsCountByOrderService;
use App\Services\OrderItemInput\GetAvailableGoodsByOrderItemInputService;
use App\Services\OrderItemInput\MergeDuplicateOrderItemInputService;
use App\Services\OrderItemInput\ValidateGoodsAvailableByOrderItemInputService;
use App\Services\OrderItemInput\ValidateOrderItemInputException;
use App\Services\StockMovement\CreateStockMovementsService;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class CreateOrderService
{
    private const int MAX_DEADLOCK_RETRIES = 5;

    public function __construct(
        private MergeDuplicateOrderItemInputService $mergeDuplicateOrderItemInputService,
        private GetAvailableGoodsByOrderItemInputService $getAvailableGoodsByOrderItemInputService,
        private ValidateGoodsAvailableByOrderItemInputService $validateGoodsAvailableByOrderItemInputService,
        private UpdateGoodsCountByOrderService $updateGoodsCountByOrderService,
        private CreateStockMovementsService $createStockMovementsService,
        private EntityManagerInterface $em,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param OrderItemInput[] $orderItemsInput
     *
     * @throws \Exception
     */
    public function __invoke(array $orderItemsInput, User $user, Request $request): Order
    {
        for ($attempt = 0; $attempt < self::MAX_DEADLOCK_RETRIES; ++$attempt) {
            try {
                $this->em->beginTransaction();
                $orderItems = ($this->mergeDuplicateOrderItemInputService)($orderItemsInput);
                $goodsKeyId = ($this->getAvailableGoodsByOrderItemInputService)($orderItems);

                if ($errors = ($this->validateGoodsAvailableByOrderItemInputService)($orderItems, $goodsKeyId)) {
                    throw new ValidateOrderItemInputException($errors);
                }

                $order = new Order();
                $order->setUser($user);
                $order->setState(Order::STATUS_PROCESSING);

                $this->addGoodsToOrder($order, $orderItems, $goodsKeyId);
                $totalPrice = $this->calculateTotalPrice($order);

                $order->setTotalPrice($totalPrice);

                ($this->createStockMovementsService)($order, $user);

                ($this->updateGoodsCountByOrderService)($order);

                $this->em->persist($order);

                $this->em->flush();
                $this->em->getConnection()->commit();
                $this->em->clear();

                return $order;
            } catch (DeadlockException) {
                $this->em->rollback();
                $this->em->clear();
                if (self::MAX_DEADLOCK_RETRIES - 1 === $attempt) {
                    throw new \Exception('Temporary conflict, please retry.', Response::HTTP_SERVICE_UNAVAILABLE);
                }
                usleep(1000 * ($attempt + 1));
            } catch (ValidateOrderItemInputException $exception) {
                $this->em->rollback();
                $this->em->clear();

                throw $exception;
            } catch (\Throwable $exception) {
                $this->em->getConnection()->rollBack();
                $this->em->clear();
                $this->logger->error('Error in handle order create', [
                    'exception' => $exception,
                    'other_data' => $request->getContent(),
                ]);

                throw $exception;
            }
        }

        throw new \Exception('Temporary conflict, please retry.', Response::HTTP_SERVICE_UNAVAILABLE);
    }

    /**
     * @param OrderItemInput[] $orderItems
     * @param Good[]           $goodsKeyId
     */
    private function addGoodsToOrder(Order $order, array $orderItems, array $goodsKeyId): void
    {
        foreach ($orderItems as $orderItem) {
            $good = $goodsKeyId[$orderItem->id];

            $orderGood = new OrderGood();
            $orderGood->setGood($good);
            $orderGood->setCount($orderItem->count);
            $orderGood->setPrice($good->getPrice());
            $this->em->persist($orderGood);

            $order->addOrderGood($orderGood);
        }
    }

    private function calculateTotalPrice(Order $order): int
    {
        $totalPrice = 0;
        foreach ($order->getOrderGoods() as $orderGood) {
            $totalPrice += $orderGood->getPrice() * $orderGood->getCount();
        }

        return $totalPrice;
    }
}
