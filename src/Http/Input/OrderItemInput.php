<?php

namespace App\Http\Input;

use Symfony\Component\Validator\Constraints as Assert;

class OrderItemInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Type(type: 'integer')]
        public int $id,

        #[Assert\NotBlank]
        #[Assert\Type(type: 'integer')]
        #[Assert\Positive]
        public int $count,
    ) {
    }
}
