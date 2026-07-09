<?php

namespace App\Services\StockMovement;

use App\Entity\Order;
use App\Entity\User;

interface CreateStockMovementsInterface
{
    public function __invoke(Order $order, User $user): void;
}
