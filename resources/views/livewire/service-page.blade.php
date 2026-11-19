<div class="mx-auto max-w-7xl py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Глобас — служебная страница</h1>
            <p class="mt-1 text-sm text-gray-500">
                Состояние учётной записи: подписка, тарифный период, заказы и токен.
                Данные компании на этой странице не показываются.
            </p>
        </div>

        @if ($testPageUrl !== null)
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ $testPageUrl }}" class="text-ui-accent underline underline-offset-2">Тестовая страница</a>
            </div>
        @endif
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <livewire:globas.subscription />

        <x-sat::card title="Состояние" description="Параметры подключения из конфига, без секретов">
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
                <dt class="text-ui-muted">Базовый URL API</dt>
                <dd class="break-all">{{ $configuration['base_url'] }}</dd>

                <dt class="text-ui-muted">Версия API</dt>
                <dd>{{ $configuration['api_version'] }}</dd>

                <dt class="text-ui-muted">Кэш</dt>
                <dd>{{ $configuration['store'] }}, префикс <span class="font-mono text-ui-xs">{{ $configuration['prefix'] }}</span></dd>

                <dt class="text-ui-muted">Срок жизни токена</dt>
                <dd>{{ intdiv($configuration['token_ttl'], 3600) }} ч ({{ $configuration['token_ttl'] }} с)</dd>

                <dt class="text-ui-muted">Шаблон критериев</dt>
                <dd class="break-all font-mono text-ui-xs">{{ $configuration['criteria_template'] !== '' ? $configuration['criteria_template'] : 'не задан' }}</dd>
            </dl>

            <div class="mt-3 grid gap-1">
                <p class="text-ui-xs text-ui-muted">Включённые блоки карточки ({{ count($configuration['enabled']) }})</p>
                <p class="text-ui-sm">{{ implode(', ', $configuration['enabled']) }}</p>
                <p class="text-ui-xs text-ui-muted">
                    Подписка, тарифный период и заказы в этот список не входят: это служебные блоки.
                </p>
            </div>
        </x-sat::card>

        <livewire:globas.tariff-period />

        <x-sat::card title="Токен" description="Значение токена не показывается">
            @if ($this->token === null)
                <p class="text-ui-sm text-ui-muted">
                    Токена в кэше нет: он будет получен при первом запросе к Глобасу.
                </p>
            @else
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-ui-sm">
                    <dt class="text-ui-muted">Статус</dt>
                    <dd>{{ $this->token->statusLabel() }}</dd>

                    <dt class="text-ui-muted">Получен</dt>
                    <dd>{{ $this->token->receivedAt?->format('d.m.Y H:i') ?? '—' }}</dd>

                    <dt class="text-ui-muted">Истекает</dt>
                    <dd>{{ $this->token->expiresAt?->format('d.m.Y H:i') ?? '—' }}</dd>

                    <dt class="text-ui-muted">Осталось</dt>
                    <dd>{{ $this->token->remainingLabel() ?? '—' }}</dd>
                </dl>
            @endif

            @if ($tokenError)
                <p class="mt-3 text-ui-sm text-red-700">{{ $tokenError }}</p>
            @endif

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-sat::button type="button" size="sm" variant="outline" wire:click="refreshToken" wire:loading.attr="disabled">
                    Обновить токен
                </x-sat::button>

                @if ($tokenRefreshed)
                    <span class="text-xs text-gray-500">Токен обновлён</span>
                @endif
            </div>
        </x-sat::card>

        <div class="lg:col-span-2">
            <livewire:globas.orders />
        </div>
    </div>
</div>
