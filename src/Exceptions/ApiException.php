<?php

declare(strict_types=1);

namespace Anzims\Globas\Exceptions;

/**
 * API ответил ошибкой. Тело ответа и учётные данные в сообщение не попадают.
 */
final class ApiException extends GlobasException
{
    public function __construct(
        string $message,
        private readonly int $status,
        private readonly ?string $apiComment = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * Пояснение API (`commentRu`), если оно есть.
     */
    public function apiComment(): ?string
    {
        return $this->apiComment;
    }
}
