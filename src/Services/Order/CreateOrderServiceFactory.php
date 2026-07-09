<?php

namespace App\Services\Order;

use App\Services\Good\UpdateGoodsCountByOrderInterface;
use App\Services\OrderItemInput\GetAvailableGoodsByOrderItemsInputInterface;
use App\Services\OrderItemInput\MergeDuplicateOrderItemInputInterface;
use App\Services\OrderItemInput\ValidateGoodsAvailableByOrderItemInputInterface;
use App\Services\StockMovement\CreateStockMovementsInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

readonly class CreateOrderServiceFactory
{
    public function __construct(
        private MergeDuplicateOrderItemInputInterface $mergeDuplicateOrderItemInputService,
        private GetAvailableGoodsByOrderItemsInputInterface $getAvailableGoodsByOrderItemInputService,
        private ValidateGoodsAvailableByOrderItemInputInterface $validateGoodsAvailableByOrderItemInputService,
        private UpdateGoodsCountByOrderInterface $updateGoodsCountByOrderService,
        private CreateStockMovementsInterface $createStockMovementsService,
        private EntityManagerInterface $em,
        private LoggerInterface $logger,
    ) {
    }

    public function generate(): CreateOrderService
    {
        $createOrderService = new CreateOrderService(
            $this->mergeDuplicateOrderItemInputService,
            $this->getAvailableGoodsByOrderItemInputService,
            $this->validateGoodsAvailableByOrderItemInputService,
            $this->updateGoodsCountByOrderService,
            $this->createStockMovementsService,
            $this->em,
            $this->logger,
        );

        return $createOrderService;
    }
}
