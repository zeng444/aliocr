<?php

namespace Qwen\ImageOcr\Exception;

/**
 * API 请求异常，包含 HTTP 状态码和原始响应体
 */
class ApiException extends OcrException
{
    /** @var int */
    private $statusCode;

    /** @var string */
    private $responseBody;

    public function __construct(string $message, int $statusCode = 0, string $responseBody = '', \Throwable $previous = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode   = $statusCode;
        $this->responseBody = $responseBody;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }
}
