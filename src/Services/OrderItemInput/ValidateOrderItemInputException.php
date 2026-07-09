<?php

namespace App\Services\OrderItemInput;

class ValidateOrderItemInputException extends \Exception
{
    /** @var string[] */
    private array $messages;

    /**
     * @param string[] $messages
     */
    public function __construct(array $messages)
    {
        $message = $messages[0] ?? '';
        $this->messages = $messages;
        parent::__construct($message);
    }

    /**
     * @return string[]
     */
    public function getMessages(): array
    {
        return $this->messages;
    }
}
