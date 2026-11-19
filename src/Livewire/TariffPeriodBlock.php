<?php

declare(strict_types=1);

namespace Anzims\Globas\Livewire;

use Anzims\Globas\Enums\RegistrationNumberType;
use Anzims\Globas\Exceptions\GlobasException;
use Anzims\Globas\GlobasManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Тарифный период: попала ли компания в число уже запрошенных в текущем
 * периоде. Вопрос задаётся ИНН/ОГРН и решается явной кнопкой — компания
 * ищется в Глобасе, список периода запрашивается живым запросом.
 */
final class TariffPeriodBlock extends Component
{
    public string $inn = '';

    public ?string $numberType = null;

    /**
     * idle | found | not_found | error
     */
    #[Locked]
    public string $state = 'idle';

    #[Locked]
    public ?string $companyId = null;

    #[Locked]
    public ?string $companyName = null;

    #[Locked]
    public ?bool $included = null;

    #[Locked]
    public int $companiesCount = 0;

    #[Locked]
    public ?string $error = null;

    public function check(): void
    {
        $this->resetResult();

        $number = trim($this->inn);

        if ($number === '') {
            $this->state = 'error';
            $this->error = 'Укажите ИНН или ОГРН';

            return;
        }

        try {
            $manager = app(GlobasManager::class);
            $type = RegistrationNumberType::tryFrom((string) $this->numberType) ?? RegistrationNumberType::Tax;

            $lookup = $manager->company($number, $type);

            if (! $lookup->isFound() || $lookup->company === null) {
                $this->state = 'not_found';
                $this->error = $lookup->reason;

                return;
            }

            $this->companyId = $lookup->company->companyId;
            $this->companyName = $lookup->company->name;

            $period = $manager->refreshTariffPeriod();

            $this->companiesCount = $period->count();
            $this->included = $period->contains($this->companyId);
            $this->state = 'found';
        } catch (GlobasException $e) {
            $this->state = 'error';
            $this->error = $e->getMessage();
        }
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = 'globas::livewire.tariff-period';

        return view($view);
    }

    private function resetResult(): void
    {
        $this->state = 'idle';
        $this->companyId = null;
        $this->companyName = null;
        $this->included = null;
        $this->companiesCount = 0;
        $this->error = null;
    }
}
