<?php

namespace App\Services\OrderItemInput;

use App\Entity\Good;
use App\Http\Input\OrderItemInput;
use App\Repository\GoodRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

readonly class GetAvailableGoodsByOrderItemInputService implements GetAvailableGoodsByOrderItemsInputInterface
{
    public function __construct(
        private GoodRepository $goodRepository,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param OrderItemInput[] $orderItems
     *
     * @return Good[]
     *
     * @throws \Exception
     */
    public function __invoke(array $orderItems): array
    {
        $goodsIds = array_keys($orderItems);

        $goods = $this->goodRepository->getByIds($goodsIds);
        $goodsKeyId = [];
        foreach ($goods as $good) {
            $id = $good->getId();
            if (null === $id) {
                $this->logger->error('Good entity must have an ID.', [
                    'other_data' => json_encode($good),
                ]);

                throw new \Exception('Server error. Please try latter.', Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            $goodsKeyId[$id] = $good;
        }

        return $goodsKeyId;
    }
}
