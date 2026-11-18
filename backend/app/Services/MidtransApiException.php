<?php

namespace App\Services;

/**
 * Exception untuk error dari Midtrans Core API.
 *
 * Menyimpan HTTP status code dan raw response body dari Midtrans
 * agar controller bisa memberi respons yang informatif ke client.
 */
class MidtransApiException extends \RuntimeException
{
    private array $responseBody;

    public function __construct(string $message, int $statusCode, array $responseBody = [])
    {
        parent::__construct($message, $statusCode);
        $this->responseBody = $responseBody;
    }

    /** Raw response body dari Midtrans API */
    public function getResponseBody(): array
    {
        return $this->responseBody;
    }
}
