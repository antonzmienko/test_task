<?php

namespace App\Http\Controller;

use App\Http\Input\OrderInput;
use App\Services\Order\CreateOrderServiceFactory;
use App\Services\OrderItemInput\ValidateOrderItemInputException;
use App\Services\User\GetUserService;
use App\Services\User\NotFoundUserException;
use Doctrine\DBAL\Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

readonly class OrderController
{
    public function __construct(
        private GetUserService $getUserService,
        private CreateOrderServiceFactory $createOrderServiceFactory,
    ) {
    }

    /**
     * @throws NotFoundUserException
     * @throws Exception
     * @throws \Exception|ExceptionInterface
     */
    #[Route('/api/order', name: 'api.order', methods: 'POST')]
    public function __invoke(Request $request, SerializerInterface $serializer, ValidatorInterface $validator): Response
    {
        $orderInput = $this->parseOrderInput($request, $serializer, $validator);

        $user = ($this->getUserService)($orderInput->userId);

        $createOrderService = $this->createOrderServiceFactory->generate();
        $order = $createOrderService($orderInput->goods, $user);

        return new Response(
            json_encode([
                'result' => [
                    'id' => $order->getId(),
                ],
            ], JSON_THROW_ON_ERROR),
            Response::HTTP_CREATED,
            ['content-type' => 'application/json']
        );
    }

    /**
     * @throws ExceptionInterface
     * @throws ValidateOrderItemInputException
     * @throws \JsonException
     */
    private function parseOrderInput(
        Request $request,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
    ): OrderInput {
        try {
            $orderInput = $serializer->deserialize(
                $request->getContent(),
                OrderInput::class,
                'json',
                [DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true],
            );
        } catch (PartialDenormalizationException $e) {
            throw new ValidateOrderItemInputException(array_map(static fn ($error) => $error->getMessage(), $e->getNotNormalizableValueErrors()));
        }

        $violations = $validator->validate($orderInput);
        if (count($violations) > 0) {
            throw new ValidateOrderItemInputException(array_map(static fn ($violation) => $violation->getMessage(), iterator_to_array($violations)));
        }

        return $orderInput;
    }
}
