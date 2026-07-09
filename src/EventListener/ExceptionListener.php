<?php

namespace App\EventListener;

use App\Services\OrderItemInput\ValidateOrderItemInputException;
use App\Services\User\NotFoundUserException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class ExceptionListener
{
    #[AsEventListener(event: KernelEvents::EXCEPTION)]
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof ValidateOrderItemInputException) {
            $event->setResponse(new Response(
                json_encode(['result' => false, 'messages' => $exception->getMessages()], JSON_THROW_ON_ERROR),
                Response::HTTP_BAD_REQUEST,
                ['Content-Type' => 'application/json'],
            ));

            return;
        }

        if ($exception instanceof NotFoundUserException) {
            $event->setResponse(new Response(
                json_encode(['result' => false, 'messages' => [$exception->getMessage()]], JSON_THROW_ON_ERROR),
                $exception->getCode(),
                ['Content-Type' => 'application/json'],
            ));

            return;
        }

        $statusCode = 0 === $exception->getCode() ? Response::HTTP_INTERNAL_SERVER_ERROR : $exception->getCode();

        $event->setResponse(new Response(
            json_encode(['result' => false, 'messages' => ['Server error. Please try latter.']], JSON_THROW_ON_ERROR),
            $statusCode,
            ['Content-Type' => 'application/json'],
        ));
    }
}
