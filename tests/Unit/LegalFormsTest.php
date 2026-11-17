<?php

declare(strict_types=1);

use Anzims\Globas\Contracts\LegalFormProvider;
use Anzims\Globas\Support\LegalForms;

it('вырезает ОПФ из полного названия', function () {
    $result = app(LegalForms::class)->normalize('Общество с ограниченной ответственностью «Ромашка»');

    expect($result->shortName)->toBe('ООО «Ромашка»')
        ->and($result->legalForm)->toBe('ООО')
        ->and($result->replaced)->toBeTrue();
});

it('применяет длинные правила раньше коротких', function () {
    $result = app(LegalForms::class)->normalize('Публичное акционерное общество «Вектор»');

    expect($result->shortName)->toBe('ПАО «Вектор»')
        ->and($result->legalForm)->toBe('ПАО');
});

it('не трогает уже сокращённое название', function () {
    $result = app(LegalForms::class)->normalize('ООО «Ромашка»');

    expect($result->shortName)->toBe('ООО «Ромашка»')
        ->and($result->replaced)->toBeFalse();
});

it('добавляет правила из конфига', function () {
    config(['globas.legal_forms.extra' => ['ФОНД' => ['Благотворительн[а-яё]{0,6}\s+фонд']]]);

    $result = app(LegalForms::class)->normalize('Благотворительный фонд «Помощь»');

    expect($result->shortName)->toBe('ФОНД «Помощь»')
        ->and($result->legalForm)->toBe('ФОНД');
});

it('ставит правила провайдера поверх дефолтных', function () {
    $provider = new class implements LegalFormProvider
    {
        public function rules(): array
        {
            return ['ХОЛДИНГ' => ['Группа компаний']];
        }
    };

    $legalForms = new LegalForms(
        defaults: (array) require __DIR__.'/../../resources/legal-forms.php',
        provider: $provider,
    );

    expect($legalForms->normalize('Группа компаний «Восток»')->shortName)->toBe('ХОЛДИНГ «Восток»')
        ->and($legalForms->normalize('Общество с ограниченной ответственностью «Юг»')->shortName)->toBe('ООО «Юг»');
});

it('не считает границей слова кавычки', function () {
    $result = app(LegalForms::class)->normalize('Общество с ограниченной ответственностью"Каскад"');

    expect($result->shortName)->toContain('ООО')
        ->and($result->replaced)->toBeTrue();
});
