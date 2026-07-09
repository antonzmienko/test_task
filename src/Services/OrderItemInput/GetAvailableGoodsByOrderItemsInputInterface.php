<?php

namespace App\Services\OrderItemInput;

use App\Entity\Good;
use App\Http\Input\OrderItemInput;

interface GetAvailableGoodsByOrderItemsInputInterface
{
    /**
     * @param OrderItemInput[] $orderItems
     *
     * @return Good[]
     *
     * @throws \Exception
     */
    public function __invoke(array $orderItems): array;
}
