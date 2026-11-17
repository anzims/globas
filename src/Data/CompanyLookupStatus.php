<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

enum CompanyLookupStatus: string
{
    case Found = 'found';

    case NotFound = 'not_found';

    case Failed = 'failed';
}
