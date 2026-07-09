<?php

namespace App\Services\OrderItemInput;

use App\Http\Input\OrderItemInput;

class MergeDuplicateOrderItemInputService
{
    /**
     * @param OrderItemInput[] $goods
     *
     * @return OrderItemInput[]
     */
    public function __invoke(array $goods): array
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
}
