<?php

namespace App\Services\OrderItemInput;

use App\Entity\Good;
use App\Http\Input\OrderItemInput;

class ValidateGoodsAvailableByOrderItemInputService implements ValidateGoodsAvailableByOrderItemInputInterface
{
    /**
     * @param OrderItemInput[] $orderItems
     * @param Good[]           $goodsKeyId
     *
     * @return string[]
     */
    public function __invoke(array $orderItems, array $goodsKeyId): array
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
}
