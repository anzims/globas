<?php

declare(strict_types=1);

use Anzims\Globas\Data\CriteriaItem;
use Anzims\Globas\Data\CriteriaReport;
use Anzims\Globas\Support\CriteriaCatalogue;

it('критерий 230 — красный, подпись «Риск налоговой проверки» с комментарием в скобках', function () {
    $item = CriteriaItem::fromArray([
        'id' => '230',
        'name' => 'Риск налоговой проверки',
        'comment' => 'Признаки',
    ]);

    expect($item->style)->toContain('text-red-700')
        ->and($item->commentLine)->toBe('Риск налоговой проверки (Признаки)')
        ->and($item->sort)->toBe(1);
});

it('неизвестный id — без стиля и в конце списка', function () {
    $item = CriteriaItem::fromArray(['id' => '999999', 'name' => 'Неизвестный критерий']);

    expect($item->style)->toBe('')
        ->and($item->commentLine)->toBeNull()
        ->and($item->sort)->toBe(CriteriaCatalogue::UNKNOWN_SORT);
});

it('критерии с одинаковым sort упорядочены по названию', function () {
    $report = CriteriaReport::fromArray([
        'detectedCriteriaList' => [
            ['id' => '999998', 'name' => 'Б'],
            ['id' => '999999', 'name' => 'А'],
            ['id' => '230', 'name' => 'Риск'],
        ],
    ]);

    $names = array_map(fn ($item) => $item->name, $report->groups[0]->items);

    expect($names)->toBe(['Риск', 'А', 'Б']);
});

it('один список и одна группировка: две группы без дублей и без notDetected', function () {
    $report = CriteriaReport::fromArray([
        'detectedCriteriaList' => [
            ['id' => '230', 'name' => 'Риск', 'criteriaTypeDescription' => 'Критерии, требующие внимания'],
            ['id' => '230', 'name' => 'Риск', 'criteriaTypeDescription' => 'Критерии, требующие внимания'],
            ['id' => '40', 'name' => 'Долг', 'criteriaTypeDescription' => 'Критерии активности'],
        ],
        'notDetectedCriteriaList' => [
            ['id' => '999', 'name' => 'Прочее', 'criteriaTypeDescription' => 'Критерии активности'],
        ],
    ]);

    $titles = array_map(fn ($group) => $group->title, $report->groups);

    expect($report->groups)->toHaveCount(2)
        ->and($titles)->toBe(['Критерии, требующие внимания', 'Критерии активности'])
        ->and($report->groups[0]->items)->toHaveCount(1)
        ->and($report->groups[1]->items)->toHaveCount(1)
        ->and(array_map(fn ($item) => $item->name, $report->groups[0]->items))->toBe(['Риск'])
        ->and(array_map(fn ($item) => $item->name, $report->groups[1]->items))->toBe(['Долг']);
});
