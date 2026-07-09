<?php

namespace App\Services\OrderItemInput;

use App\Http\Input\OrderItemInput;

interface MergeDuplicateOrderItemInputInterface
{
    /**
     * @param OrderItemInput[] $orderItemsInput
     *
     * @return OrderItemInput[] array
     */
    public function __invoke(array $orderItemsInput): array;
}
