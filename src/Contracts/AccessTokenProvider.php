<?php

declare(strict_types=1);

namespace Anzims\Globas\Contracts;

use Anzims\Globas\Exceptions\AuthenticationException;

interface AccessTokenProvider
{
    /**
     * @throws AuthenticationException
     */
    public function token(): string;

    /**
     * Сбросить закэшированный токен: следующий вызов получит новый.
     */
    public function forget(): void;
}
