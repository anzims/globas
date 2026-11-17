<?php

declare(strict_types=1);

namespace Anzims\Globas\Contracts;

interface LegalFormProvider
{
    /**
     * Правила «шаблоны → сокращение» поверх дефолтных.
     *
     * Приложение или globas-pro может привязать провайдер поверх своего
     * справочника (в stasi — XXHR.XXHR_CKPP_LOOKUP_VALUES, lookup_type LEGAL_FORM).
     *
     * @return array<string, list<string>> сокращение => список шаблонов
     */
    public function rules(): array;
}
