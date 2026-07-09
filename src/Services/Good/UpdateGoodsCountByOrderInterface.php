<?php

namespace App\Services\Good;

use App\Entity\Order;

interface UpdateGoodsCountByOrderInterface
{
    public function __invoke(Order $order): void;
}
