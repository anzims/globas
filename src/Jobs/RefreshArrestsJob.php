<?php

declare(strict_types=1);

namespace Anzims\Globas\Jobs;

use Anzims\Globas\Enums\OrderStatus;
use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\GlobasManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Заказ справки о приостановлении счетов и опрос статуса.
 *
 * В веб-запросе ничего не ждёт: заказ ставится этим job, опрос — повторным
 * запуском с задержкой очереди (без sleep()). Кулдаун — из конфига блока.
 */
final class RefreshArrestsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 60;

    public const MAX_POLLS = 6;

    public const POLL_DELAY_SECONDS = 15;

    public function __construct(
        public string $number,
        public ?string $numberType = null,
        public int $poll = 0,
    ) {}

    public function uniqueId(): string
    {
        return 'globas-arrests:'.sha1($this->number);
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->uniqueId()))->expireAfter(900)];
    }

    public function handle(GlobasManager $manager): void
    {
        $type = RegistrationNumberType::tryFrom((string) $this->numberType) ?? RegistrationNumberType::Tax;

        if ($this->poll === 0) {
            $this->order($manager, $type);

            return;
        }

        $guid = Cache::get($this->orderKey());

        if (! is_string($guid) || $guid === '') {
            return;
        }

        $status = $manager->orderStatus($guid);

        if ($status === OrderStatus::Ready) {
            $manager->refreshSuspendedAccounts($this->number, $type);
            Cache::forget($this->orderKey());

            return;
        }

        if ($status->isFinished()) {
            Cache::forget($this->orderKey());

            return;
        }

        if ($this->poll < self::MAX_POLLS) {
            $this->scheduleNextPoll();
        }
    }

    private function order(GlobasManager $manager, RegistrationNumberType $type): void
    {
        if (Cache::has($this->cooldownKey())) {
            return;
        }

        $result = $manager->createArrestsOrder($this->number, $type);

        Cache::put($this->cooldownKey(), true, $this->cooldownSeconds());

        if ($result === null || ! $result->isAccepted()) {
            return;
        }

        Cache::put($this->orderKey(), (string) $result->orderGuid, 86400);

        $this->scheduleNextPoll();
    }

    private function scheduleNextPoll(): void
    {
        self::dispatch($this->number, $this->numberType, $this->poll + 1)
            ->delay(now()->addSeconds(self::POLL_DELAY_SECONDS));
    }

    private function cooldownKey(): string
    {
        return 'globas:arrests:cooldown:'.sha1($this->number);
    }

    private function orderKey(): string
    {
        return 'globas:arrests:order:'.sha1($this->number);
    }

    private function cooldownSeconds(): int
    {
        return max(0, (int) config('globas.blocks.suspended_accounts.order_cooldown', 300));
    }
}
