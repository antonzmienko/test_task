<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class OrderController
{
    #[Route('/api/order', name: 'api.order', methods: 'GET')]
    public function handle(): Response
    {
        return new Response(
            'Content',
            Response::HTTP_OK,
            ['content-type' => 'text/html']
        );
    }
}
