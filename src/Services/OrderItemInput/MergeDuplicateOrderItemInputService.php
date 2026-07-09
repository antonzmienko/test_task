<?php

namespace App\Services\OrderItemInput;

use App\Http\Input\OrderItemInput;

class MergeDuplicateOrderItemInputService implements MergeDuplicateOrderItemInputInterface
{
    /**
     * @param OrderItemInput[] $orderItemsInput
     *
     * @return OrderItemInput[]
     */
    public function __invoke(array $orderItemsInput): array
    {
        $resultArrGoods = [];

        foreach ($orderItemsInput as $good) {
            if (array_key_exists($good->id, $resultArrGoods)) {
                $resultArrGoods[$good->id]->count = $resultArrGoods[$good->id]->count + $good->count;
            } else {
                $resultArrGoods[$good->id] = $good;
            }
        }

        return $resultArrGoods;
    }
}
