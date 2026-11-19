<div>
    @if ($error)
        <x-sat::card title="Подписка" description="Состояние учётной записи Глобас">
            <x-sat::empty-state compact icon="alert" color="red" title="Не удалось загрузить" :description="$error" />

            <div class="mt-3">
                <x-sat::button type="button" size="sm" variant="outline" wire:click="refresh" wire:loading.attr="disabled">
                    Повторить
                </x-sat::button>
            </div>
        </x-sat::card>
    @elseif ($this->subscription)
        <x-globas::subscription :section="$this->subscription" :refreshed="$refreshed" />
    @else
        <x-sat::card title="Подписка" description="Состояние учётной записи Глобас">
            <div class="grid gap-3 text-sm text-gray-600">
                <p>
                    Запрос к API расходует остаток объектов подписки, поэтому данные
                    запрашиваются только по кнопке, а не при открытии страницы.
                </p>

                <div>
                    <x-sat::button type="button" size="sm" wire:click="refresh" wire:loading.attr="disabled">
                        Запросить данные подписки
                    </x-sat::button>
                </div>
            </div>
        </x-sat::card>
    @endif
</div>
