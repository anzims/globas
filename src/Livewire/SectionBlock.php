<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Livewire\Concerns\LoadsSection;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Общая обвязка блока: включённость по конфигу, mount, render.
 * Конкретный блок добавляет только вычисляемый DTO и шаблон.
 */
abstract class SectionBlock extends Component
{
    use LoadsSection;

    /**
     * Вид блока: `cards` (карточки) или `compact` (строка таблицы),
     * для правой колонки — `summary`.
     */
    #[Locked]
    public string $variant = 'cards';

    public function mount(string $inn, ?string $numberType = null, string $variant = 'cards'): void
    {
        $this->variant = $variant;

        if (! $this->isEnabled()) {
            $this->inn = $inn;
            $this->numberType = $numberType;
            $this->state = 'disabled';

            return;
        }

        $this->bootSection($inn, $numberType);
    }

    /**
     * Ключ в `config('globas.blocks.enabled')`; выключенный блок не делает запросов.
     */
    abstract protected function blockKey(): string;

    abstract protected function view(): string;

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->view();

        return view($view);
    }

    protected function isEnabled(): bool
    {
        return (bool) config('globas.blocks.enabled.'.$this->blockKey(), true);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function payload(): ?array
    {
        return $this->cachedPayload();
    }
}
