<?php

namespace App\Services\Good;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;

readonly class UpdateGoodsCountByOrderService implements UpdateGoodsCountByOrderInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(Order $order): void
    {
        $orderGoods = $order->getOrderGoods();
        foreach ($orderGoods as $orderGood) {
            $good = $orderGood->getGood();
            if (!$good) {
                throw new \LogicException('OrderGood must reference a persisted good. Order good: '.$orderGood->getId());
            }

            $good->setCount($good->getCount() - $orderGood->getCount());
            $this->em->persist($good);
        }
    }
}
