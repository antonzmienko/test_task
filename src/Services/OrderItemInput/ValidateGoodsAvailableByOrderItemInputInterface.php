<?php

namespace App\Services\OrderItemInput;

use App\Entity\Good;
use App\Http\Input\OrderItemInput;

interface ValidateGoodsAvailableByOrderItemInputInterface
{
    /**
     * @param OrderItemInput[] $orderItems
     * @param Good[]           $goodsKeyId
     *
     * @return string[]
     */
    public function __invoke(array $orderItems, array $goodsKeyId): array;
}
