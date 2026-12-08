<?php

namespace App\Exceptions;

use RuntimeException;

class SaleProcessingException extends RuntimeException
{
    public int $statusCode;

    /** @var array<int, string> */
    public array $errors;

    /**
     * @param  array<int, string>  $errors
     */
    public function __construct(string $message, int $statusCode = 400, array $errors = [])
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errors = ! empty($errors) ? $errors : [$message];
    }
}
