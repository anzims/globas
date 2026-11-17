<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Contracts\LegalFormProvider;

/**
 * Провайдер по умолчанию: правил нет, работают только дефолты и конфиг.
 */
final class NullLegalFormProvider implements LegalFormProvider
{
    public function rules(): array
    {
        return [];
    }
}
