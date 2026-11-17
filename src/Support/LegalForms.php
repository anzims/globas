<?php

declare(strict_types=1);

namespace Anzims\Globas\Support;

use Anzims\Globas\Contracts\LegalFormProvider;
use Anzims\Globas\Data\NormalizedName;

/**
 * ОПФ из полного названия: правила «шаблоны → сокращение», от длинных к коротким.
 *
 * Набор по умолчанию лежит в resources/legal-forms.php; поверх него —
 * config('globas.legal_forms.extra') и провайдер (в globas-pro — справочник из БД).
 */
final class LegalForms
{
    /** @var array<string, list<string>> */
    private array $memo = [];

    /**
     * @param  array<string, list<string>>  $defaults
     * @param  array<string, list<string>>  $extra
     */
    public function __construct(
        private readonly array $defaults,
        private readonly array $extra = [],
        private readonly ?LegalFormProvider $provider = null,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            defaults: (array) require __DIR__.'/../../resources/legal-forms.php',
            extra: (array) config('globas.legal_forms.extra', []),
        );
    }

    public function normalize(string $name): NormalizedName
    {
        $compiled = $this->compile();

        $result = $name;
        $replaced = false;
        $legalForm = null;

        foreach ($compiled as $rule) {
            $next = preg_replace($rule['regex'], $rule['replacement'], $result);

            if ($next !== null && $next !== $result) {
                $replaced = true;
                $legalForm ??= $rule['replacement'];
                $result = $next;
            }
        }

        $collapsed = preg_replace('/\s+/u', ' ', trim($result));

        return new NormalizedName($collapsed ?? trim($result), $legalForm, $replaced);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        if ($this->memo !== []) {
            return $this->memo;
        }

        $sets = [$this->defaults, $this->extra, $this->provider?->rules() ?? []];

        $merged = [];

        foreach ($sets as $set) {
            foreach ($set as $replacement => $patterns) {
                $key = (string) $replacement;
                $list = $merged[$key] ?? [];

                foreach ($patterns as $pattern) {
                    if ($pattern !== '') {
                        $list[] = $pattern;
                    }
                }

                $merged[$key] = array_values(array_unique($list));
            }
        }

        return $this->memo = $merged;
    }

    /**
     * @return list<array{regex: string, replacement: string, length: int}>
     */
    private function compile(): array
    {
        $compiled = [];

        foreach ($this->rules() as $replacement => $patterns) {
            foreach ($patterns as $pattern) {
                $compiled[] = [
                    'regex' => self::compilePattern($pattern),
                    'replacement' => (string) $replacement,
                    'length' => self::patternLength($pattern),
                ];
            }
        }

        usort($compiled, fn (array $a, array $b): int => $b['length'] <=> $a['length']);

        return $compiled;
    }

    private static function compilePattern(string $pattern): string
    {
        // Кавычки не являются границей слова, поэтому \b для них не ставим.
        if (str_contains($pattern, '"')) {
            return '/'.str_replace('/', '\/', $pattern).'/ui';
        }

        return '/\b'.$pattern.'\b/ui';
    }

    private static function patternLength(string $pattern): int
    {
        $clean = preg_replace('/[\[\]\{\}\(\)\?\:\*\+\.\\\\\^]/u', '', $pattern) ?? $pattern;

        return mb_strlen($clean);
    }
}
