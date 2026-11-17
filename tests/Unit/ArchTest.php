<?php

declare(strict_types=1);

arch('пакет не знает о приложении и не пишет в сессию')
    ->expect('Anzims\Globas')
    ->not->toUse([
        'App',
        'env',
        'session',
        'dd',
        'dump',
        'sleep',
    ]);

arch('в src нет sleep и session')
    ->expect('Anzims\Globas')
    ->not->toUse(['sleep', 'session']);
