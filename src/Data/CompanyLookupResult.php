<?php

declare(strict_types=1);

namespace Anzims\Globas\Data;

/**
 * Итог поиска компании. Пустой ответ и нерезидент — это notFound, а не ошибка:
 * иначе «нет данных» превращалось бы в красный блок на экране.
 */
final readonly class CompanyLookupResult
{
    private function __construct(
        public CompanyLookupStatus $status,
        public ?CompanyIdentity $company = null,
        public ?string $reason = null,
    ) {}

    public static function found(CompanyIdentity $company): self
    {
        return new self(CompanyLookupStatus::Found, $company);
    }

    public static function notFound(?string $reason = null): self
    {
        return new self(CompanyLookupStatus::NotFound, null, $reason);
    }

    public static function failed(string $reason): self
    {
        return new self(CompanyLookupStatus::Failed, null, $reason);
    }

    public function isFound(): bool
    {
        return $this->status === CompanyLookupStatus::Found;
    }
}
