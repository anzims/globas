<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Признаки организационно-правовой формы по её тексту.
 */
final class LegalForm
{
    /**
     * ИП приходит полной формой «Индивидуальный предприниматель» или «ИП».
     */
    public static function isEntrepreneur(?string $legalForm): bool
    {
        if ($legalForm === null) {
            return false;
        }

        return mb_stripos($legalForm, 'предпринимател') !== false
            || mb_strtoupper(trim($legalForm)) === 'ИП';
    }
}
