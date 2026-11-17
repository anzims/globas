<?php

declare(strict_types=1);

namespace Anzims\Globas\Exceptions;

/**
 * Исчерпан локальный лимит запросов на токен или API ответил 429.
 */
final class RateLimitExceededException extends GlobasException
{
    public function __construct(string $message, private readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }

    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
