<?php

declare(strict_types=1);

use Anzims\Globas\Support\LegalForm;

it('узнаёт ИП по полной и краткой форме', function () {
    expect(LegalForm::isEntrepreneur('Индивидуальный предприниматель'))->toBeTrue()
        ->and(LegalForm::isEntrepreneur('Индивидуальный Предприниматель'))->toBeTrue()
        ->and(LegalForm::isEntrepreneur('ИП'))->toBeTrue()
        ->and(LegalForm::isEntrepreneur(' ип '))->toBeTrue();
});

it('не считает ИП другие организационно-правовые формы', function () {
    expect(LegalForm::isEntrepreneur('Общество с ограниченной ответственностью'))->toBeFalse()
        ->and(LegalForm::isEntrepreneur('ООО'))->toBeFalse()
        ->and(LegalForm::isEntrepreneur('Акционерное общество'))->toBeFalse()
        ->and(LegalForm::isEntrepreneur(null))->toBeFalse()
        ->and(LegalForm::isEntrepreneur(''))->toBeFalse();
});
