<?php

namespace App\View\Components;

use App\Domain\Subscription\EntitlementRules;
use App\Domain\Subscription\PlanCapability;
use App\Models\Plan;
use App\Support\Rupiah;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** What one plan contains, from config/plans.php (FR-SUB-014). A sold plan lists what it adds to the plan before it. `feeApart`: the page shows the platform fee next to the price. `phoneShort`: fewer features before the fold on a phone. */
class PlanFeatures extends Component
{
    /** @var list<string> */
    public array $features;

    /** @var list<string> */
    public array $comingSoon;

    public string $key;

    public function __construct(public ?Plan $plan = null, public string $planKey = '', public ?int $short = null, public bool $feeApart = false, public ?int $phoneShort = null)
    {
        $this->key = strtolower(trim((string) ($plan->namapaket ?? $planKey)));
        $bookings = PlanCapability::limit($this->key, 'bookings', $plan);
        $services = PlanCapability::limit($this->key, 'services', $plan);
        $fee = (int) config('plans.'.$this->key.'.platform_fee', 0);
        $this->features = array_values(array_map(fn (string $feature): string => strtr($feature, [
            ':bookings' => $bookings === 0 ? 'Booking online tanpa batas' : 'Hingga '.number_format($bookings, 0, ',', '.').' booking online/bulan',
            ':fee' => $fee === 0 || $this->feeApart ? '' : ', biaya '.Rupiah::format($fee).' per transaksi',
            ':services' => $services === 0 ? 'Layanan tanpa batas' : 'Hingga '.number_format($services, 0, ',', '.').' layanan',
        ]), EntitlementRules::advertisedFeatures($this->key)));
        $this->comingSoon = array_values((array) config('plans.'.$this->key.'.coming_soon', []));
    }

    public function render(): View
    {
        return view('components.shared.plan-features');
    }
}
