<?php

namespace App\Services\StockMovement;

use App\Entity\Order;
use App\Entity\OrderGood;
use App\Entity\StockMovement;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

readonly class CreateStockMovementsService implements CreateStockMovementsInterface
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(Order $order, User $user): void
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
}
