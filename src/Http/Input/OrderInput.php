<?php

namespace App\Http\Input;

use Symfony\Component\Validator\Constraints as Assert;

class OrderInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Type(type: 'integer')]
        public int $userId,

        /** @var OrderItemInput[] */
        #[Assert\NotBlank]
        #[Assert\Valid]
        public array $goods,
    ) {
    }
}
