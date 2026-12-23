<?php
class HttpException extends RuntimeException
{
    public function __construct(string $message, private int $statusCode = 422)
    {
        parent::__construct($message);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
