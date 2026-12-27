<?php

namespace Tests\Feature\Owner;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPresentationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 08:00:00.123456', 'Asia/Jakarta'));
    }

    public function test_payment_countdown_is_an_integer_even_with_fractional_seconds_remaining(): void
    {
        $tenant = Tenant::factory()->create();
        $plan = Plan::create(['namapaket' => 'small', 'hargabulanan' => 149000, 'maxlayanan' => 5, 'maxbooking' => 300]);
        $payment = Payment::factory()->create([
            'idtenant' => $tenant->id, 'idplan' => $plan->id, 'tipe' => 'subscription',
            'provider' => 'singapay', 'expired_at' => now()->addSeconds(120)->startOfSecond(),
            'payment_url' => 'https://gateway.example.test/pay',
        ]);

        $response = $this->actingAs($tenant->user)->get(route('owner.checkout.payment', $payment))->assertOk();
        $this->assertSame(1, preg_match('/countdown:\s*(\d+),/', $response->getContent(), $match));
        $this->assertSame('119', $match[1]);
    }

    public function test_landing_pricing_advertises_features_whose_module_is_released(): void
    {
        foreach (['basic', 'basic-plus', 'premium'] as $key) {
            foreach (config('plans.'.$key.'.feature_modules') as $feature => $module) {
                $this->assertArrayHasKey($module, config('modules'), "Plan {$key} feature {$feature} names unknown module {$module}.");
            }
        }

        $labels = function (string $html, string $key): array {
            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
            $nodes = (new \DOMXPath($document))->query('//ul[@data-plan-features="'.$key.'"]//span[@data-feature-label]');

            return array_map(fn (\DOMNode $node): string => trim($node->textContent), iterator_to_array($nodes));
        };

        $landing = $this->get('/')->assertOk()->getContent();
        $this->assertContains('Halaman booking dengan logo dan warna sendiri', $labels($landing, 'basic'));
        $this->assertContains('Laporan jam ramai dan pelanggan setia', $labels($landing, 'basic-plus'));
        $this->assertContains('Domain sendiri', $labels($landing, 'premium'));

        config(['modules.reports' => 'hidden']);
        $this->assertNotContains('Laporan jam ramai dan pelanggan setia', $labels($this->get('/')->assertOk()->getContent(), 'basic-plus'));
    }

    public function test_landing_and_owner_page_show_the_same_plan_list(): void
    {
        $tenant = Tenant::factory()->create();
        config(['plans.basic.features' => ['Fitur bersama', ':services', ':bookings'], 'plans.basic.limits.services' => 7, 'plans.basic.limits.bookings' => 123]);
        $landing = $this->get('/')->assertOk();
        $owner = $this->actingAs($tenant->user)->get(route('owner.subscription'))->assertOk();

        foreach ([$landing, $owner] as $response) {
            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $labels = (new \DOMXPath($document))->query('//ul[@data-plan-features="basic"]//span[@data-feature-label]');
            $this->assertSame(['Fitur bersama', 'Hingga 7 layanan', 'Hingga 123 booking online/bulan'],
                array_map(fn (\DOMNode $node): string => trim($node->textContent), iterator_to_array($labels)));
        }
    }
}
