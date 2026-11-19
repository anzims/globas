<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

/**
 * Каталог критериев ФНС: ID → [подпись, стиль, порядок, дописывать comment].
 *
 * Перенесён из lara11 (GlobasCriteriaReport) как данные: стиль зависит от ID,
 * а не от факта обнаружения. Неизвестный ID — без стиля, в конец списка.
 */
final class CriteriaCatalogue
{
    public const UNKNOWN_SORT = 1000000;

    public const STYLES = [
        'red' => 'text-red-700 hover:text-red-900 bg-red-50 hover:!bg-red-100',
        'yellow' => 'text-yellow-800 bg-yellow-100 hover:!bg-yellow-50',
        'blue' => 'text-blue-700 hover:text-blue-900 bg-blue-50 hover:!bg-blue-100',
        'green' => 'text-green-700 hover:text-green-900 bg-green-50 hover:!bg-green-100',
        'fuchsia' => 'text-fuchsia-700 hover:text-fuchsia-900 bg-fuchsia-50 hover:!bg-fuchsia-100',
    ];

    /**
     * Числовые ID критериев — ключи массива, поэтому int.
     *
     * @var array<int, array{0: string, 1: string, 2: int, 3: bool}>
     */
    private const MAP = [
        '230' => ['Риск налоговой проверки', 'red', 1, true],
        '40' => ['Задолженность по налогам', 'red', 2, true],
        '39' => ['Налоговая нагрузка меньше среднеотраслевых значений', 'red', 3, true],
        '29' => ['Отсутствует бухгалтерская отчетность', 'red', 4, true],
        '249' => ['Ответчик в арбитражных делах с ФНС', 'red', 5, false],
        '1' => ['Рассматривается дело о банкротстве', 'red', 6, false],
        '81' => ['В процессе ликвидации, реорганизации и банкротства', 'red', 7, true],
        '54' => ['В реестре недобросовестных поставщиков', 'red', 8, false],
        '68' => ['Задолженность перед персоналом по оплате труда, ФССП', 'red', 9, false],
        '134' => ['Арест имущества, ФССП', 'red', 10, false],
        '79' => ['Задолженность по налогам, ФССП', 'red', 11, false],
        '6' => ['Признаки преднамеренного и фиктивного банкротства', 'red', 12, false],
        '180' => ['Субсидиарная ответственность в деле о банкротстве', 'red', 13, false],
        '181' => ['Возмещение убытков в деле о банкротстве', 'red', 14, false],
        '127' => ['Юридический адрес недостоверен ', 'red', 15, true],
        '43' => ['Страна учредителя – офшор', 'red', 16, false],
        '44' => ['Страна учредителя в черном или сером списке ФАТФ', 'red', 17, false],
        '192' => ['Страна учредителя не осуществляет автообмен финансовой информацией с РФ', 'red', 18, false],
        '154' => ['Учредитель зарегистрирован в стране, совершающей в отношении РФ недружественные действия (Распоряжение Правительства №430-р)', 'red', 19, false],
        '45' => ['Учредитель/участник не из РФ', 'red', 20, false],
        '46' => ['Руководитель не из РФ', 'red', 21, false],
        '56' => ['name', 'red', 100, false],
        '84' => ['name', 'red', 100, false],
        '85' => ['name', 'red', 100, false],
        '58' => ['name', 'red', 100, false],
        '60' => ['name', 'red', 100, false],
        '130' => ['name', 'red', 100, false],
        '62' => ['name', 'red', 100, false],
        '185' => ['name', 'red', 100, false],
        '63' => ['name', 'red', 100, false],
        '69' => ['name', 'red', 100, false],
        '237' => ['name', 'red', 100, false],
        '135' => ['name', 'red', 100, false],
        '167' => ['name', 'red', 100, false],
        '165' => ['name', 'red', 100, false],
        '166' => ['name', 'red', 100, false],
        '200' => ['name', 'red', 100, false],
        '201' => ['name', 'red', 100, false],
        '170' => ['name', 'red', 100, false],
        '168' => ['name', 'red', 100, false],
        '169' => ['name', 'red', 100, false],
        '188' => ['name', 'red', 100, false],
        '186' => ['name', 'red', 100, false],
        '187' => ['name', 'red', 100, false],
        '173' => ['name', 'red', 100, false],
        '171' => ['name', 'red', 100, false],
        '172' => ['name', 'red', 100, false],
        '176' => ['name', 'red', 100, false],
        '174' => ['name', 'red', 100, false],
        '175' => ['name', 'red', 100, false],
        '191' => ['name', 'red', 100, false],
        '189' => ['name', 'red', 100, false],
        '190' => ['name', 'red', 100, false],
        '179' => ['name', 'red', 100, false],
        '177' => ['name', 'red', 100, false],
        '178' => ['name', 'red', 100, false],
        '212' => ['name', 'red', 100, false],
        '199' => ['Руководитель в реестре лиц, уволенных в связи с утратой доверия (возможное совпадение, требуется дополнительная проверка)', 'red', 101, false],
        '247' => ['name', 'yellow', 200, false],
        '248' => ['name', 'yellow', 200, false],
        '77' => ['name', 'yellow', 200, false],
        '78' => ['name', 'yellow', 200, false],
        '19' => ['name', 'yellow', 200, false],
        '122' => ['name', 'yellow', 200, false],
        '123' => ['name', 'yellow', 200, false],
        '124' => ['name', 'yellow', 200, false],
        '27' => ['name', 'yellow', 200, false],
        '129' => ['name', 'yellow', 200, false],
        '28' => ['name', 'yellow', 200, false],
        '138' => ['name', 'yellow', 200, false],
        '140' => ['name', 'yellow', 200, false],
        '110' => ['name', 'yellow', 200, false],
        '49' => ['name', 'yellow', 200, false],
        '161' => ['name', 'blue', 300, false],
        '164' => ['name', 'blue', 300, false],
        '162' => ['name', 'blue', 300, false],
        '163' => ['name', 'blue', 300, false],
        '87' => ['name', 'green', 100, false],
        '89' => ['name', 'green', 100, false],
        '90' => ['name', 'green', 100, false],
        '119' => ['name', 'green', 100, false],
        '121' => ['name', 'green', 100, false],
        '95' => ['name', 'green', 100, false],
        '99' => ['name', 'green', 100, false],
        '100' => ['name', 'green', 100, false],
        '101' => ['name', 'green', 100, false],
        '102' => ['name', 'green', 100, false],
        '103' => ['name', 'green', 100, false],
        '106' => ['name', 'green', 100, false],
        '218' => ['name', 'green', 100, false],
        '107' => ['name', 'green', 100, false],
        '158' => ['name', 'green', 100, false],
        '159' => ['name', 'green', 100, false],
        '160' => ['name', 'green', 100, false],
        '108' => ['name', 'green', 100, false],
        '88' => ['name', 'green', 100, false],
        '91' => ['name', 'green', 100, false],
    ];

    /**
     * @return array{commentLine: string, style: string, sort: int, appendComment: bool}
     */
    public static function for(string $id, ?string $comment = null): array
    {
        $entry = ctype_digit($id) ? (self::MAP[(int) $id] ?? null) : null;
        [$line, $styleName, $sort, $append] = $entry ?? ['', '', self::UNKNOWN_SORT, false];

        if ($append && $comment !== null && $comment !== '') {
            $line = trim($line).' ('.trim($comment).')';
        }

        return [
            'commentLine' => $line,
            'style' => self::STYLES[$styleName] ?? '',
            'sort' => $sort,
            'appendComment' => $append,
        ];
    }
}
