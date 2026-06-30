<?php

namespace App\Http\Controller;

use App\Entity\Good;
use App\Entity\Order;
use App\Entity\OrderGood;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Http\Input\OrderInput;
use App\Http\Input\OrderItemInput;
use App\Repository\GoodRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class OrderController
{
    public function __construct(
        private UserRepository $userRepository,
        private GoodRepository $goodRepository,
        private EntityManagerInterface $em,
    ) {
    }

    #[Route('/api/order', name: 'api.order', methods: 'POST')]
    public function handle(Request $request, SerializerInterface $serializer, ValidatorInterface $validator): Response
    {
        $orderInput = $this->parseOrderInput($request, $serializer, $validator);
        if ($orderInput instanceof Response) {
            return $orderInput;
        }

        // проверяем пользователя
        if (!$user = $this->getUser($orderInput->userId)) {
            return $this->badRequest([
                sprintf('User %s not found.', $orderInput->userId),
            ]);
        }

        // проверяем дубли товаров, складываем одинаковые
        $orderItemsUniqueAndSummarise = $this->aggregateSumGoods($orderInput->goods);

        $goodsKeyId = $this->getAvailableGoods($orderItemsUniqueAndSummarise);

        // проверяем товары и их остатки
        if ($errors = $this->validateGoodsAvailable($orderItemsUniqueAndSummarise, $goodsKeyId)) {
            return $this->badRequest($errors);
        }

        // создаем заказ
        $order = $this->createOrder($orderItemsUniqueAndSummarise, $goodsKeyId, $user);

        // создаем записи по движению товаров
        $this->createStockMovements($order, $user);

        // обновляем остатки
        $this->updateGoodsCount($order, $goodsKeyId);

        $this->em->flush();
        $this->em->clear();

        $content = [
            'result' => [
                'id' => $order->getId(),
            ],
        ];

        return new Response(
            json_encode($content, JSON_THROW_ON_ERROR),
            Response::HTTP_CREATED,
            ['content-type' => 'application/json']
        );
    }

    private function parseOrderInput(
        Request $request,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
    ): OrderInput|Response {
        try {
            $orderInput = $serializer->deserialize(
                $request->getContent(),
                OrderInput::class,
                'json',
                [DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true],
            );
        } catch (PartialDenormalizationException $e) {
            return $this->badRequest(array_map(static fn ($error) => $error->getMessage(), $e->getNotNormalizableValueErrors()));
        }

        $violations = $validator->validate($orderInput);
        if (count($violations) > 0) {
            return $this->badRequest(array_map(static fn ($violation) => $violation->getMessage(), iterator_to_array($violations)));
        }

        return $orderInput;
    }

    /**
     * @param string[] $messages
     */
    private function badRequest(array $messages): Response
    {
        return new Response(
            json_encode(['result' => false, 'messages' => $messages], JSON_THROW_ON_ERROR),
            Response::HTTP_BAD_REQUEST,
            ['Content-Type' => 'application/json'],
        );
    }

    private function getUser(int $userId): User|false
    {
        /** @var User|null $user */
        $user = $this->userRepository->find($userId);

        return $user ?? false;
    }

    /**
     * @param OrderItemInput[] $goods
     *
     * @return OrderItemInput[]
     */
    private function aggregateSumGoods(array $goods): array
    {
        $resultArrGoods = [];

        foreach ($goods as $good) {
            if (array_key_exists($good->id, $resultArrGoods)) {
                $resultArrGoods[$good->id]->count = $resultArrGoods[$good->id]->count + $good->count;
            } else {
                $resultArrGoods[$good->id] = $good;
            }
        }

        return $resultArrGoods;
    }

    /**
     * @param OrderItemInput[] $orderItems
     *
     * @return Good[]
     */
    private function getAvailableGoods(array $orderItems): array
    {
        $goodsIds = array_keys($orderItems);

        $goods = $this->goodRepository->getByIds($goodsIds);
        $goodsKeyId = [];
        foreach ($goods as $good) {
            $id = $good->getId();
            if (null === $id) {
                throw new \LogicException('Good loaded from database must have an ID.');
            }

            $goodsKeyId[$id] = $good;
        }

        return $goodsKeyId;
    }

    /**
     * @param OrderItemInput[] $orderItems
     * @param Good[]           $goodsKeyId
     *
     * @return string[]
     */
    private function validateGoodsAvailable(array $orderItems, array $goodsKeyId): array
    {
        $errors = [];

        foreach ($orderItems as $orderItem) {
            $goodEntity = $goodsKeyId[$orderItem->id] ?? false;

            if (!$goodEntity) {
                $errors[] = sprintf('Good %s not found', $orderItem->id);
                continue;
            }

            if ($goodEntity->getCount() < $orderItem->count) {
                $errors[] = sprintf('Good %s is out of stock', $orderItem->id);
            }
        }

        return $errors;
    }

    /**
     * @param OrderItemInput[] $orderItemsUniqueAndSummarise
     * @param Good[]           $goodsKeyId
     */
    private function createOrder(array $orderItemsUniqueAndSummarise, array $goodsKeyId, User $user): Order
    {
        $totalPrice = 0;

        $order = new Order();
        $order->setUser($user);
        $order->setState(Order::STATUS_PROCESSING);

        foreach ($orderItemsUniqueAndSummarise as $orderItem) {
            $good = $goodsKeyId[$orderItem->id];

            $orderGood = new OrderGood();
            $orderGood->setGood($good);
            $orderGood->setCount($orderItem->count);
            $orderGood->setPrice($good->getPrice());
            $this->em->persist($orderGood);

            $order->addOrderGood($orderGood);
            $totalPrice += $orderGood->getPrice() * $orderGood->getCount();
        }

        $order->setTotalPrice($totalPrice);

        $this->em->persist($order);

        return $order;
    }

    /**
     * @params User $user
     */
    private function createStockMovements(Order $order, User $user): void
    {
        /** @var OrderGood $orderGood */
        foreach ($order->getOrderGoods() as $orderGood) {
            $stockMovement = new StockMovement();
            $stockMovement->setOperationType(StockMovement::OPERATION_TYPE_CONSUMPTION);
            $stockMovement->setUser($user);
            $stockMovement->setGood($orderGood->getGood());
            $stockMovement->setCount($orderGood->getCount());
            $this->em->persist($stockMovement);
        }
    }

    /**
     * @param Good[] $goodsKeyId
     */
    private function updateGoodsCount(Order $order, array $goodsKeyId): void
    {
        $orderGoods = $order->getOrderGoods();
        foreach ($orderGoods as $orderGood) {
            $goodId = $orderGood->getGood()?->getId();
            if (null === $goodId) {
                throw new \LogicException('OrderGood must reference a persisted good.');
            }

            $good = $goodsKeyId[$goodId];
            $good->setCount($good->getCount() - $orderGood->getCount());
            $this->em->persist($good);
        }
    }
}
